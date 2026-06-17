<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Activity;
use App\Models\DriveFile;

class Folder extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'user_id',
        'parent_id',
        'status',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent()
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    public function sharedUsers()
    {
        return $this->belongsToMany(User::class, 'folder_shares')
            ->withPivot('permission_type')
            ->withTimestamps();
    }

    // ADD THIS
    public function files()
    {
        return $this->hasMany(DriveFile::class, 'folder_id');
    }
}