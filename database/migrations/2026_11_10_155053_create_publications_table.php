<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 35)->unique();

            $table->unsignedBigInteger('wp_post_id')->nullable()->unique();

            $table->string('title');
            $table->string('short_title')->nullable();

            $table->longText('content');
            $table->text('excerpt')->nullable();
            $table->longText('short_content')->nullable();

            $table->string('source')->nullable();
            $table->string('status')->default('draft');

            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('comments_count')->default(0);
            $table->unsignedBigInteger('likes_count')->default(0);
            $table->unsignedBigInteger('shares_count')->default(0);

            $table->timestamp('published_at')->nullable();

            $table->foreignId('publication_type_id')
                ->nullable()
                ->constrained('publication_types')
                ->nullOnDelete();

            $table->foreignId('cover_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('author_id')
                ->nullable()
                ->constrained('authors')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
