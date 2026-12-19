
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comment_likes', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 35)->unique();

            $table->foreignId('comment_id')
                ->constrained('comments')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('visitor_hash', 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('comment_id');
            $table->index('visitor_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_likes');
    }
};
