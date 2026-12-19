
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_views', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 35)->unique();

            $table->foreignId('publication_id')
                ->constrained('publications')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('visitor_hash', 64)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['publication_id', 'created_at']);
            $table->index('visitor_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_views');
    }
};
