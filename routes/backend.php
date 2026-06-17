<?php

use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\PermissionController;
use App\Http\Controllers\Backend\ProfileController;
use App\Http\Controllers\Backend\RoleController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\MyDriveController;
use App\Http\Controllers\SharedWithMeController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','checkUserStatus'])->group(function () {
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/dashboard', 'home')->name('dashboard');
    });
    // setting routes;
    Route::middleware(['permission:setting-index|setting-create|setting-edit|setting-delete'])->group(function () {

//        Route::resource('setting',SettingController::class);
        Route::controller(SettingController::class)->group(function () {
            Route::get('setting/{slug}', 'index')->name('setting.index');
            Route::post('setting-store', 'store')->name('setting.store');
        });

    });

    // profile routes;
    Route::controller(ProfileController::class)->group(function () {
        Route::get('profile', 'profile')->name('profile');
        Route::post('profile', 'profileUpdate')->name('profile.update');
        Route::post('user-status-update', 'profileChangeStatus')->name('user-status-update')->middleware('permission:profile-status-update');
        //change password
        Route::get('change-password', 'passwordChange')->name('change-password');
        Route::post('check-old-password', 'oldPasswordCheck')->name('check-old-password');

        Route::get('new-password', 'newPassword')->name('new-password');
        Route::post('password-update', 'passwordUpdate')->name('password-update');
    });

    Route::middleware(['permission:user-index|user-create|user-edit|user-delete'])->group(function () {
        Route::resource('user',UserController::class);
    });
    //confidential routes
    Route::middleware(['permission:role-index|role-create|role-edit|role-delete'])->group(function () {
        Route::resource('role',RoleController::class);
    });
    Route::middleware(['permission:permission-index|permission-create|permission-edit|permission-delete'])->group(function () {
        Route::resource('permission',PermissionController::class);
    });


    Route::get('/folders', [FolderController::class, 'index']);
    Route::post('/folders', [FolderController::class, 'store']);

    Route::post('/folders/{id}/share', [FolderController::class, 'share']);
    Route::post('/folders/{id}/rename', [FolderController::class, 'rename']);
    Route::post('/folders/{id}/trash', [FolderController::class, 'moveToTrash']);
    Route::get('/users-list', [FolderController::class, 'getUsers']);
    Route::post('/files/upload', [FolderController::class, 'uploadFile']);
    Route::get('/files/download/{id}', [FolderController::class, 'downloadFile']);
    Route::post('/files/{id}/trash', [FolderController::class, 'moveFileToTrash']);
    Route::get('/folders/{id}/download', [FolderController::class, 'downloadFolder']);
    Route::post('/files/{id}/share', [FolderController::class, 'shareFile']);


    Route::post('/activity/log', [FolderController::class, 'logActivity']);
    Route::get('/activity/suggestions', [FolderController::class, 'getSuggestions']);

    Route::get('/mydrive', [MyDriveController::class, 'index'])->name('mydrive');
    Route::get('/shared_with_me', [SharedWithMeController::class, 'index'])->name('shared_with_me');
    Route::get('/create', [SharedWithMeController::class, 'create']);

    Route::get('/trash', [TrashController::class, 'index'])->name('trash');
    Route::get('/gettrash', [TrashController::class, 'create']);


Route::post('/folders/{id}/restore', [FolderController::class, 'restore']); 
Route::delete('/folders/{id}/force-delete', [FolderController::class, 'forceDelete']);
Route::post('/files/{id}/restore', [FolderController::class, 'restoreFile']);  
Route::delete('/files/{id}/force-delete', [FolderController::class, 'forceDelete']); 
Route::post('/trash/empty', [FolderController::class, 'emptyTrash']);

});
?>
