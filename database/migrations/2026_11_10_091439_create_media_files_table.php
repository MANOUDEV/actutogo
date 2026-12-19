<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 32)->unique();

            $table->unsignedBigInteger('wp_media_id')->nullable()->unique();
            $table->unsignedBigInteger('wp_post_id')->nullable();
            $table->unsignedBigInteger('wp_author_id')->nullable();

            $table->foreignId('media_type_id')->nullable()->constrained('media_types')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('slug', 255)->nullable();

            $table->string('file_path', 500)->nullable();
            $table->text('file_url')->nullable();

            $table->string('mime_type', 150);
            $table->string('file_extension', 20)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            $table->string('alt_text', 500)->nullable();
            $table->string('title', 255)->nullable();
            $table->text('caption')->nullable();
            $table->longText('description')->nullable();

            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            $table->json('metadata')->nullable();

            $table->boolean('is_external')->default(true);
            $table->boolean('is_active')->default(true);

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
