<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Folder;
use App\Models\DriveFile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SharedWithMeController extends Controller
{
    public function index()
    {
        return view('backend.shared_with_me.index');
    }

    public function create(Request $request)
    {
        $userId = Auth::id();
        $parentId = $request->query('parent_id'); // ফোল্ডারের ভেতরে ঢোকার জন্য আইডি

        // 📁 ১. শেয়ারড ফোল্ডার কুয়েরি
        $sharedFolders = Folder::where('status', 'active')
            ->where(function ($query) use ($parentId, $userId) {
                if ($parentId) {
                    // ফোল্ডারের ভেতরে থাকলে শুধু সেই ফোল্ডারের চাইল্ড ফোল্ডার আসবে
                    $query->where('parent_id', $parentId);
                } else {
                    // রুট পেজে থাকলে সরাসরি শেয়ার করা মেইন ফোল্ডারগুলো আসবে
                    $query->where('user_id', '!=', $userId)
                          ->whereHas('sharedUsers', function ($q) use ($userId) {
                              $q->where('users.id', $userId);
                          });
                }
            })
            ->with(['owner', 'sharedUsers'])
            ->get()
            ->map(function ($folder) use ($userId) {
                // রোল সেট করা
                $sharedUser = $folder->sharedUsers->firstWhere('id', $userId);
                if ($sharedUser && $sharedUser->pivot) {
                    $folder->role = $sharedUser->pivot->permission_type;
                } else {
                    // যদি প্যারেন্ট ফোল্ডার থেকে পারমিশন ইনহেরিট করে
                    $folder->role = $this->getParentFolderRole($folder, $userId);
                }
                return $folder;
            });

        // 📄 ২. শেয়ারড ফাইল কুয়েরি
        $sharedFiles = DriveFile::where('status', 'active')
            ->where(function ($query) use ($parentId, $userId) {
                if ($parentId) {
                    // ফোল্ডারের ভেতরে থাকলে শুধু সেই ফোল্ডারের ফাইল আসবে
                    $query->where('folder_id', $parentId);
                } else {
                    // রুট পেজে থাকলে সরাসরি শেয়ার করা ফাইল বা শেয়ারড ফোল্ডারের রুট ফাইল আসবে
                    $query->where('user_id', '!=', $userId)
                          ->where(function($q) use ($userId) {
                              $q->whereHas('folder.sharedUsers', function ($sq) use ($userId) {
                                  $sq->where('users.id', $userId);
                              });
                              if (method_exists(DriveFile::class, 'sharedUsers')) {
                                  $q->orWhereHas('sharedUsers', function ($sq) use ($userId) {
                                      $sq->where('users.id', $userId);
                                  });
                              }
                          });
                }
            })
            ->with(['owner', 'folder.sharedUsers'])
            ->latest()
            ->get()
            ->map(function ($file) use ($userId) {
                // ফাইলের রোল সেট করা
                if ($file->folder) {
                    $sharedUser = $file->folder->sharedUsers->firstWhere('id', $userId);
                    $file->role = $sharedUser && $sharedUser->pivot ? $sharedUser->pivot->permission_type : 'viewer';
                } else {
                    $file->role = 'viewer';
                }

                $file->url = Storage::disk('public')->url($file->path);
                return $file;
            });

        return response()->json([
            'shared_folders' => $sharedFolders,
            'shared_files'   => $sharedFiles,
            'current_folder_role' => $parentId ? $this->getDirectFolderRole($parentId, $userId) : null
        ]);
    }

    // চাইল্ড ফোল্ডারের পারমিশন বের করার হেল্পার মেথড
    private function getParentFolderRole($folder, $userId) {
        $parent = $folder->parent;
        while ($parent) {
            $sharedUser = $parent->sharedUsers->firstWhere('id', $userId);
            if ($sharedUser && $sharedUser->pivot) {
                return $sharedUser->pivot->permission_type;
            }
            $parent = $parent->parent;
        }
        return 'viewer';
    }

    private function getDirectFolderRole($folderId, $userId) {
        $folder = Folder::with('sharedUsers')->find($folderId);
        if(!$folder) return 'viewer';
        $sharedUser = $folder->sharedUsers->firstWhere('id', $userId);
        return $sharedUser && $sharedUser->pivot ? $sharedUser->pivot->permission_type : $this->getParentFolderRole($folder, $userId);
    }
}