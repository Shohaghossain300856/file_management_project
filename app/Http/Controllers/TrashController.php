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
class TrashController extends Controller
{
    public function index()
    {
        return view('backend.trash.trash');

    }

public function create(Request $request)
{
    $userId = Auth::id();
    $parentId = $request->query('parent_id');

    // 📁 ১. ফোল্ডার কোয়েরি ফিল্টারিং
    $folders = Folder::where('status', 'trash') // শুধুমাত্র ট্র্যাশ হওয়া ফোল্ডার
        ->where('user_id', $userId) // শুধুমাত্র এই ইউজারের নিজস্ব ফোল্ডার
        ->where(function ($query) use ($parentId) {
            if ($parentId) {
                // ট্র্যাশের ভেতরে কোনো ফোল্ডারে ঢুকলে তার চাইল্ড ফোল্ডারগুলো আসবে
                $query->where('parent_id', $parentId);
            } else {
                // মেইন ট্র্যাশ রুটে শুধুমাত্র রুট ফোল্ডার অথবা এমন ফোল্ডার আসবে যার প্যারেন্ট ট্র্যাশে নাই
                $query->where(function($q) {
                    $q->whereNull('parent_id')
                      ->orWhereHas('parent', function($parentQuery) {
                          $parentQuery->where('status', 'active');
                      });
                });
            }
        })
        ->with(['owner']) // শুধু ওনারের ডেটা নিলেই চলবে
        ->latest()
        ->get()
        ->map(function ($folder) {
            // ফ্রন্টএন্ড যাতে ব্রেক না করে, তাই ডিফল্ট একটা রোল ওনার দিয়ে রাখা হলো
            $folder->role = 'owner'; 
            return $folder;
        });

    // 📄 ২. ফাইল কোয়েরি ফিল্টারিং
    $files = DriveFile::where('status', 'trash') // শুধুমাত্র ট্র্যাশ হওয়া ফাইল
        ->where('user_id', $userId) // শুধুমাত্র এই ইউজারের নিজস্ব ফাইল
        ->where(function ($query) use ($parentId) {
            if ($parentId) {
                // ফোল্ডারের ভেতরে থাকলে ওই ফোল্ডারের ট্র্যাশ ফাইলগুলো আসবে
                $query->where('folder_id', $parentId);
            } else {
                // মেইন ট্র্যাশ রুটে শুধুমাত্র সরাসরি ডিলিট করা রুট ফাইলগুলো আসবে
                $query->where(function($q) {
                    $q->whereNull('folder_id')
                      ->orWhereHas('folder', function($folderQuery) {
                          $folderQuery->where('status', 'active');
                      });
                });
            }
        })
        ->with(['owner', 'folder'])
        ->latest()
        ->get()
        ->map(function ($file) {
            // ফ্রন্টএন্ডের জন্য ডিফল্ট রোল এবং ফাইলের পাবলিক ইউআরএল জেনারেট
            $file->role = 'owner';
            $file->url = Storage::disk('public')->exists($file->path) 
                ? Storage::disk('public')->url($file->path) 
                : null;
            return $file;
        });

    return response()->json([
        'my_folders'     => $folders,
        'shared_folders' => [], 
        'files'          => $files,
    ]);
}

  }  
