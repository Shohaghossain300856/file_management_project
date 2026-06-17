<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
   {
        Schema::create('folder_shares', function (Blueprint $table) {

            $table->id();

            $table->foreignId('folder_id')
                ->constrained('folders')
                ->onDelete('cascade');

            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');

            $table->enum('permission_type', [
                'viewer',
                'downloader',
                'editor'
            ])->default('viewer');

            $table->timestamps();

            $table->unique([
                'folder_id',
                'user_id'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_shares');
    }
};