<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;
    protected $table = 'activities'; 

    protected $fillable = [
        'user_id',
        'folder_id',
        'drive_file_id',
        'action_type',
    ];

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function file()
    {
        return $this->belongsTo(DriveFile::class, 'drive_file_id');
    }
}
