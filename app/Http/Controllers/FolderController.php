<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Folder;
use App\Models\User;
use App\Models\DriveFile;
use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Illuminate\Support\Facades\Auth;

class FolderController extends Controller
{
 public function index(Request $request)
{
    $userId = Auth::id();
    $parentId = $request->query('parent_id');

    if ($parentId) {
        $parentFolder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($parentId);

        if (!$this->canViewFolder($parentFolder, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to open this folder.'
            ], 403);
        }
    }

    $folders = Folder::where('status', 'active')
        ->where(function ($query) use ($parentId) {
            if ($parentId) {
                $query->where('parent_id', $parentId);
            } else {
                $query->whereNull('parent_id');
            }
        })
        ->where('user_id', $userId) 
        ->with(['owner', 'sharedUsers', 'parent.sharedUsers'])->latest()
        ->get()
        ->map(function ($folder) use ($userId) {
            $folder->role = $this->getFolderRole($folder, $userId);
            return $folder;
        });

    $files = DriveFile::where('status', 'active')
        ->where(function ($query) use ($parentId) {
            if ($parentId) {
                $query->where('folder_id', $parentId);
            } else {
                $query->whereNull('folder_id');
            }
        })
        ->where('user_id', $userId) 
        ->with(['owner', 'folder'])
        ->latest()
        ->get()
        ->map(function ($file) use ($userId) {
            $file->role = $this->getFileRole($file, $userId);
            $file->url = Storage::disk('public')->url($file->path);
            return $file;
        });

    return response()->json([
        'my_folders' => $folders,
        'shared_folders' => [], 
        'files' => $files,
    ]);
}

public function logActivity(Request $request)
{
    $request->validate([
        'folder_id' => 'nullable|exists:folders,id',
        'drive_file_id' => 'nullable|exists:drive_files,id',
        'action_type' => 'required|string|in:opened,created,modified'
    ]);

    Activity::create([
        'user_id' => Auth::id(),
        'folder_id' => $request->folder_id,
        'drive_file_id' => $request->drive_file_id,
        'action_type' => $request->action_type,
    ]);

    return response()->json(['status' => 'success']);
}

public function getSuggestions()
{
    $userId = Auth::id();

    $suggestedFolders = Folder::where('folders.status', 'active')
        ->where('folders.user_id', $userId)
        ->join('activities', 'folders.id', '=', 'activities.folder_id')
        ->select('folders.*', DB::raw('MAX(activities.created_at) as last_action_at'))
        ->groupBy('folders.id')
        ->orderBy('last_action_at', 'desc')
        ->take(4)
        ->get()
        ->map(function ($folder) {
    
            $path = [];
            $current = $folder->parent; 
            while ($current) {
                array_unshift($path, $current->name);
                $current = $current->parent;
            }
            $folder->location_path = count($path) > 0 ? implode(' / ', $path) : 'Root';
            return $folder;
        });

    $suggestedFiles = DriveFile::where('drive_files.status', 'active')
        ->where('drive_files.user_id', $userId)
        ->join('activities', 'drive_files.id', '=', 'activities.drive_file_id')
        ->with(['folder']) 
        ->select('drive_files.*', DB::raw('MAX(activities.created_at) as last_action_at'))
        ->groupBy('drive_files.id')
        ->orderBy('last_action_at', 'desc')
        ->take(4)
        ->get()
        ->map(function ($file) {
            $file->url = Storage::disk('public')->url($file->path);
            $path = [];
            $current = $file->folder; 
            while ($current) {
                array_unshift($path, $current->name);
                $current = $current->parent;
            }
            
            $file->location_path = count($path) > 0 ? implode(' / ', $path) : 'Root';
            return $file;
        });
    return response()->json([
        'my_folders'     => $suggestedFolders,
        'shared_folders' => [], 
        'files'          => $suggestedFiles,
    ]);
}
  public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9 _-]+$/',
        'parent_id' => 'nullable|exists:folders,id',
    ], [
        'name.required' => 'The folder name is required.',
        'name.regex' => 'The folder name cannot contain special characters.',
        'parent_id.exists' => 'The selected parent folder is invalid.'
    ]);

    $userId = Auth::id();
    $parentId = $request->parent_id;
    $ownerId = $userId;

    if ($parentId) {
        $parentFolder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($parentId);

        if (!$this->canEditFolder($parentFolder, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to create folder here.'
            ], 403);
        }

        $ownerId = $parentFolder->user_id;
    }

    $folder = Folder::create([
        'name' => $request->name,
        'user_id' => $ownerId,
        'parent_id' => $parentId,
        'status' => 'active',
    ]);

    $folder->load(['owner', 'sharedUsers', 'parent.sharedUsers']);
    $folder->role = $this->getFolderRole($folder, $userId);
    return response()->json($folder, 201);
}

    public function uploadFile(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:20480',
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        $userId = Auth::id();
        $folderId = $request->folder_id ?: null;
        $ownerId = $userId;

        if ($folderId) {
            $folder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($folderId);

            if (!$this->canEditFolder($folder, $userId)) {
                return response()->json([
                    'message' => 'You do not have permission to upload file here.'
                ], 403);
            }

            $ownerId = $folder->user_id;
        }

        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('drive-files', 'public');

        $file = DriveFile::create([
            'name' => $uploadedFile->getClientOriginalName(),
            'original_name' => $uploadedFile->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $uploadedFile->getClientMimeType(),
            'size' => $uploadedFile->getSize(),
            'user_id' => $ownerId,
            'folder_id' => $folderId,
            'status' => 'active',
        ]);

        $file->load(['owner', 'folder']);
        $file->role = $this->getFileRole($file, $userId);
        $file->url = Storage::disk('public')->url($file->path);

        return response()->json($file, 201);
    }

    public function downloadFile($id)
    {
        $file = DriveFile::with(['folder.sharedUsers', 'folder.parent.sharedUsers'])->findOrFail($id);
        $userId = Auth::id();

        if (!$this->canViewFile($file, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to download this file.'
            ], 403);
        }

        if (!Storage::disk('public')->exists($file->path)) {
            return response()->json([
                'message' => 'File not found in storage.'
            ], 404);
        }

        return Storage::disk('public')->download($file->path, $file->original_name);
    }

   public function downloadFolder($id)
{
    $userId = Auth::id();
    $folder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($id);
    if (!$this->canViewFolder($folder, $userId)) {
        return response()->json(['message' => 'You do not have permission to download this folder.'], 403);
    }

    $zipFileName = $folder->name . '_' . time() . '.zip';
    $zipFilePath = Storage::disk('public')->path($zipFileName);
    $zipFilePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $zipFilePath);

    $zip = new ZipArchive();

    if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $this->addFolderToZip($folder, $zip, $folder->name);
        $zip->close();
    } else {
        return response()->json(['message' => 'Could not create ZIP file.'], 500);
    }
    if (!file_exists($zipFilePath)) {
        return response()->json(['message' => 'ZIP file creation failed or path is invalid.'], 500);
    }
    return response()->download($zipFilePath, $folder->name . '.zip')->deleteFileAfterSend(true);
}

private function addFolderToZip($folder, ZipArchive $zip, $currentPath)
{
    $files = DriveFile::where('folder_id', $folder->id)->where('status', 'active')->get();
    
    foreach ($files as $file) {
        if (Storage::disk('public')->exists($file->path)) {
            $absoluteFilePath = Storage::disk('public')->path($file->path);
            $absoluteFilePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $absoluteFilePath);
            
            if (file_exists($absoluteFilePath)) {
                $zip->addFile($absoluteFilePath, $currentPath . '/' . ($file->original_name ?: $file->name));
            }
        }
    }
    $subFolders = Folder::where('parent_id', $folder->id)->where('status', 'active')->get();
    foreach ($subFolders as $subFolder) {
        $zip->addEmptyDir($currentPath . '/' . $subFolder->name);
        $this->addFolderToZip($subFolder, $zip, $currentPath . '/' . $subFolder->name);
    }
}
    
    public function shareFile(Request $request, $id)
{
    $request->validate([
        'email' => 'required|email|exists:users,email',
        'permission_type' => 'required|in:viewer,downloader,editor'
    ]);

    $file = DriveFile::findOrFail($id);
    $userId = Auth::id();

    if ($file->user_id !== $userId) {
        return response()->json([
            'message' => 'Only the owner can share this file.'
        ], 403);
    }

    $targetUser = User::where('email', $request->email)->first();

    if ($targetUser->id === $userId) {
        return response()->json([
            'message' => 'You cannot share a file with yourself.'
        ], 422);
    }

    return response()->json([
        'message' => 'File shared successfully!'
    ]);
}

    public function moveFileToTrash($id)
    {
        $file = DriveFile::with(['folder.sharedUsers', 'folder.parent.sharedUsers'])->findOrFail($id);
        $userId = Auth::id();

        if (!$this->canEditFile($file, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to delete this file.'
            ], 403);
        }

        $file->status = 'trash';
        $file->save();

        return response()->json([
            'message' => 'File moved to trash successfully.',
            'file' => $file
        ]);
    }

    public function restore($id)
    {
        $folder = Folder::find($id);
        $userId = Auth::id();

        if (!$folder) {
            return response()->json(['status' => 'error', 'message' => 'ফোল্ডারটি ডাটাবেজে খুঁজে পাওয়া যায়নি।'], 404);
        }

        if ($folder->user_id !== $userId) {
            return response()->json(['status' => 'error', 'message' => 'এই ফোল্ডারটি রিস্টোর করার অনুমতি আপনার নেই।'], 403);
        }

        $this->restoreParentChain($folder->parent_id);

        $this->restoreFolderWithChildren($folder);

        return response()->json([
            'status' => 'success',
            'message' => 'Folder and its entire chain restored successfully.'
        ], 200);
    }

    public function restoreFile($id)
    {
        $file = DriveFile::find($id);
        $userId = Auth::id();

        if (!$file) {
            return response()->json(['status' => 'error', 'message' => 'ফাইলটি ডাটাবেজে খুঁজে পাওয়া যায়নি।'], 404);
        }

        if ($file->user_id !== $userId) {
            return response()->json(['status' => 'error', 'message' => 'এই ফাইলটি রিস্টোর করার অনুমতি আপনার নেই।'], 403);
        }
        if ($file->folder_id) {
            $this->restoreParentChain($file->folder_id);
        }
        $file->status = 'active';
        $file->save();

        return response()->json([
            'status' => 'success',
            'message' => 'File and its parent structure restored successfully.',
            'file' => $file
        ], 200);
    }

    public function forceDelete($id)
{
    $userId = Auth::id();

    $folder = Folder::find($id);

    if ($folder) {
        if ($folder->user_id !== $userId) {
            return response()->json([
                'status' => 'error',
                'message' => 'এই ফোল্ডারটি স্থায়ীভাবে মুছে ফেলার অনুমতি আপনার নেই।'
            ], 403);
        }

        DB::beginTransaction();
        try {
            if (method_exists($folder, 'sharedUsers')) {
                $folder->sharedUsers()->detach();
            }

            $this->deleteFolderAndContentsChronologically($folder);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'ফোল্ডার, তার ভেতরের সব ফাইল এবং শেয়ারিং ডেটা চিরতরে মুছে ফেলা হয়েছে।'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'ফোল্ডারটি ডিলিট করতে সমস্যা হয়েছে: ' . $e->getMessage()
            ], 500);
        }
    }
    $file = DriveFile::find($id);

    if ($file) {
        if ($file->user_id !== $userId) {
            return response()->json([
                'status' => 'error',
                'message' => 'এই ফাইলটি স্থায়ীভাবে মুছে ফেলার অনুমতি আপনার নেই।'
            ], 403);
        }

        try {
            if (Storage::disk('public')->exists($file->path)) {
                Storage::disk('public')->delete($file->path);
            }
            $file->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'ফাইলটি স্টোরেজ এবং ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলা হয়েছে।'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'ফাইলটি ডিলিট করতে সমস্যা হয়েছে: ' . $e->getMessage()
            ], 500);
        }
    }

    return response()->json([
        'status' => 'error',
        'message' => 'কোনো ফাইল বা ফোল্ডার খুঁজে পাওয়া যায়নি।'
    ], 404);
}

    private function restoreParentChain($parentId)
    {
        if (!$parentId) return;

        $parentFolder = Folder::find($parentId);
        
        if ($parentFolder && $parentFolder->status === 'trash') {
            $parentFolder->status = 'active';
            $parentFolder->save();

            if ($parentFolder->parent_id) {
                $this->restoreParentChain($parentFolder->parent_id);
            }
        }
    }

    private function restoreFolderWithChildren(Folder $folder)
    {
        $folder->status = 'active';
        $folder->save();
        DriveFile::where('folder_id', $folder->id)->where('status', 'trash')->update([
            'status' => 'active'
        ]);
        $children = Folder::where('parent_id', $folder->id)->get();
        foreach ($children as $child) {
            $this->restoreFolderWithChildren($child);
        }
    }


    public function share(Request $request, $id)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'permission_type' => 'required|in:viewer,downloader,editor'
        ]);

        $folder = Folder::findOrFail($id);
        $userId = Auth::id();

        if ($folder->user_id !== $userId) {
            return response()->json([
                'message' => 'Only owner can share this folder.'
            ], 403);
        }

        $targetUser = User::where('email', $request->email)->first();

        if ($targetUser->id === $userId) {
            return response()->json([
                'message' => 'You cannot share a folder with yourself.'
            ], 422);
        }

        $folder->sharedUsers()->syncWithoutDetaching([
            $targetUser->id => [
                'permission_type' => $request->permission_type
            ]
        ]);

        return response()->json([
            'message' => 'Folder shared successfully!'
        ]);
    }

    public function getUsers()
    {
        return response()->json(
            User::where('id', '!=', Auth::id())
                ->select('id', 'name', 'email')
                ->get()
        );
    }

    public function rename(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9 _-]+$/',
        ], [
            'name.required' => 'ফোল্ডারের নাম দেওয়া আবশ্যিক।',
            'name.regex' => 'ফোল্ডারের নামে কোনো স্পেশাল ক্যারেক্টার ব্যবহার করা যাবে না।'
        ]);

        $folder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($id);
        $userId = Auth::id();

        if (!$this->canEditFolder($folder, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to rename this folder.'
            ], 403);
        }

        $folder->name = $request->name;
        $folder->save();

        $folder->role = $this->getFolderRole($folder, $userId);

        return response()->json([
            'message' => 'Folder renamed successfully.',
            'folder' => $folder
        ], 200);
    }

    public function moveToTrash($id)
    {
        $folder = Folder::with(['sharedUsers', 'parent.sharedUsers'])->findOrFail($id);
        $userId = Auth::id();

        if (!$this->canEditFolder($folder, $userId)) {
            return response()->json([
                'message' => 'You do not have permission to delete this folder.'
            ], 403);
        }

        $this->trashFolderWithChildren($folder);

        return response()->json([
            'message' => 'Folder moved to trash successfully.',
            'folder' => $folder
        ], 200);
    }

    private function getFolderRole(Folder $folder, $userId)
    {
        if ($folder->user_id == $userId) {
            return 'owner';
        }

        $sharedUser = $folder->sharedUsers->firstWhere('id', $userId);

        if ($sharedUser && $sharedUser->pivot) {
            return $sharedUser->pivot->permission_type;
        }

        if ($folder->parent) {
            $parentSharedUser = $folder->parent->sharedUsers->firstWhere('id', $userId);

            if ($parentSharedUser && $parentSharedUser->pivot) {
                return $parentSharedUser->pivot->permission_type;
            }
        }

        return 'viewer';
    }

    private function getFileRole(DriveFile $file, $userId)
    {
        if ($file->user_id == $userId) {
            return 'owner';
        }

        if ($file->folder) {
            return $this->getFolderRole($file->folder, $userId);
        }

        return 'viewer';
    }

    private function canViewFolder(Folder $folder, $userId)
    {
        if ($folder->user_id == $userId) {
            return true;
        }

        if ($folder->sharedUsers()->where('users.id', $userId)->exists()) {
            return true;
        }

        if ($folder->parent && $folder->parent->sharedUsers()->where('users.id', $userId)->exists()) {
            return true;
        }

        return false;
    }

    private function canEditFolder(Folder $folder, $userId)
    {
        if ($folder->user_id == $userId) {
            return true;
        }

        if ($folder->sharedUsers()
            ->where('users.id', $userId)
            ->where('folder_shares.permission_type', 'editor')
            ->exists()) {
            return true;
        }

        if ($folder->parent && $folder->parent->sharedUsers()
            ->where('users.id', $userId)
            ->where('folder_shares.permission_type', 'editor')
            ->exists()) {
            return true;
        }

        return false;
    }

    private function canViewFile(DriveFile $file, $userId)
    {
        if ($file->user_id == $userId) {
            return true;
        }

        if ($file->folder) {
            return $this->canViewFolder($file->folder, $userId);
        }

        return false;
    }

    private function canEditFile(DriveFile $file, $userId)
    {
        if ($file->user_id == $userId) {
            return true;
        }

        if ($file->folder) {
            return $this->canEditFolder($file->folder, $userId);
        }

        return false;
    }

    private function trashFolderWithChildren(Folder $folder)
    {
        $folder->status = 'trash';
        $folder->save();

        DriveFile::where('folder_id', $folder->id)->update([
            'status' => 'trash'
        ]);

        $children = Folder::where('parent_id', $folder->id)->get();

        foreach ($children as $child) {
            $this->trashFolderWithChildren($child);
        }
    }

 public function emptyTrash()
{
    $userId = Auth::id();

    DB::beginTransaction();

    try {
        $directTrashFiles = DriveFile::where('user_id', $userId)
            ->where('status', 'trash')
            ->get();

        foreach ($directTrashFiles as $file) {
            if (Storage::disk('public')->exists($file->path)) {
                Storage::disk('public')->delete($file->path);
            }
            $file->delete();
        }
        $trashFolders = Folder::where('user_id', $userId)
            ->where('status', 'trash')
            ->get();
        foreach ($trashFolders as $folder) {
            $this->deleteFolderAndContentsChronologically($folder);
        }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'Trash emptied successfully! All subfolders and files are completely destroyed.'
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to empty trash: ' . $e->getMessage()
        ], 500);
    }
}

private function deleteFolderAndContentsChronologically($folder)
{
    $files = DriveFile::where('folder_id', $folder->id)->get();
    foreach ($files as $file) {
        if (Storage::disk('public')->exists($file->path)) {
            Storage::disk('public')->delete($file->path); 
        }
        $file->delete();
    }

    $subFolders = Folder::where('parent_id', $folder->id)->get();
    foreach ($subFolders as $subFolder) {
        $this->deleteFolderAndContentsChronologically($subFolder);
    }
    $folder->delete();
}
}