
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {

            $table->id();

            $table->string('public_id', 35)->unique();

            // Identifiant du commentaire WordPress
            $table->unsignedBigInteger('wp_comment_id')
                ->nullable()
                ->unique();

            // Publication associée
            $table->foreignId('publication_id')
                ->constrained('publications')
                ->cascadeOnDelete();

            // Utilisateur associé
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Informations du commentateur
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();

            // Contenu et statut
            $table->text('comment');
            $table->string('status')->default('pending');

            // Commentaire parent pour les réponses
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('comments')
                ->nullOnDelete();

            // Statistiques
            $table->unsignedBigInteger('likes_count')->default(0);
            $table->unsignedBigInteger('reports_count')->default(0);
            $table->unsignedBigInteger('replies_count')->default(0);

            // Dates
            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
