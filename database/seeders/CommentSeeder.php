<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Publication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CommentSeeder extends Seeder
{
    private string $apiUrl;

    private array $publicationMap = [];

    private array $commentMap = [];

    private int $created = 0;
    private int $updated = 0;
    private int $skipped = 0;
    private int $errors = 0;

    public function run(): void
    {
        $this->apiUrl = rtrim(
            config('services.wordpress.api_url'),
            '/'
        );

        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       IMPORTATION DES COMMENTAIRES');
        $this->command->info('==============================================');

        $this->loadPublications();

        // PHASE 1 : Récupération de tous les commentaires WordPress
        $this->command->info('');
        $this->command->info('PHASE 1 - RÉCUPÉRATION DES COMMENTAIRES');
        $this->command->info('Récupération des commentaires WordPress...');

        $firstPage = $this->fetchPage(1);

        if (empty($firstPage['comments'])) {
            $this->command->warn(
                'Aucun commentaire trouvé ou réponse vide.'
            );

            return;
        }

        $totalPages = max(1, (int) ($firstPage['total_pages'] ?? 1));
        $totalComments = (int) ($firstPage['total_comments'] ?? count($firstPage['comments']));

        $comments = $firstPage['comments'];

        $this->command->info("Commentaires WordPress annoncés : {$totalComments}");
        $this->command->info("Nombre de pages : {$totalPages}");

        for ($page = 2; $page <= $totalPages; $page++) {
            $this->command->info("Récupération de la page {$page}/{$totalPages}...");

            $pageData = $this->fetchPage($page);

            if (empty($pageData['comments'])) {
                $this->command->warn("La page {$page} est vide.");
                continue;
            }

            $comments = array_merge($comments, $pageData['comments']);
        }

        $retrievedComments = count($comments);

        $this->command->info("Commentaires effectivement récupérés : {$retrievedComments}");
        $this->command->info('Récupération terminée.');

        // PHASE 2 : Importation en base avec barre de progression
        $this->command->newLine();
        $this->command->info('PHASE 2 - IMPORTATION EN BASE DE DONNÉES');
        $this->command->info('Traitement des commentaires récupérés...');

        $bar = $this->command->getOutput()->createProgressBar($retrievedComments);
        $bar->start();

        foreach ($comments as $comment) {
            $this->processComment($comment, $bar);
        }

        $bar->finish();

        $this->command->newLine(2);

        $this->displaySummary($retrievedComments);
    }

    /**
     * Charge les publications locales par ID WordPress.
     */
    private function loadPublications(): void
    {
        $this->command->info('Chargement des publications locales...');

        $this->publicationMap = Publication::withTrashed()
            ->whereNotNull('wp_post_id')
            ->pluck('id', 'wp_post_id')
            ->toArray();

        $this->command->info(
            count($this->publicationMap) . ' publications chargées.'
        );
    }

    /**
     * Récupère une page de commentaires WordPress.
     */
    private function fetchPage(int $page): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(120)
                ->retry(3, 2000)
                ->get($this->apiUrl . '/comments', [
                    'per_page' => 100,
                    'page' => $page,
                    'status' => 'approve',
                    'orderby' => 'date',
                    'order' => 'asc',
                ]);

            if ($response->status() === 400) {
                return [
                    'comments' => [],
                    'total_pages' => 1,
                    'total_comments' => 0,
                ];
            }

            $response->throw();

            return [
                'comments' => $response->json() ?? [],
                'total_pages' => (int) $response->header('X-WP-TotalPages', 1),
                'total_comments' => (int) $response->header('X-WP-Total', 0),
            ];
        } catch (Throwable $e) {
            Log::error('Erreur récupération commentaires WordPress', [
                'page' => $page,
                'message' => $e->getMessage(),
            ]);

            $this->command->error(
                "Erreur récupération commentaires page {$page}."
            );

            return [
                'comments' => [],
                'total_pages' => 1,
                'total_comments' => 0,
            ];
        }
    }

    /**
     * Importe un commentaire WordPress.
     */
    private function processComment(array $wpComment, $bar): void
    {
        try {
            $this->importComment($wpComment);
        } catch (Throwable $e) {
            $this->errors++;

            Log::error('Erreur importation commentaire WordPress', [
                'wp_comment_id' => $wpComment['id'] ?? null,
                'message' => $e->getMessage(),
            ]);
        } finally {
            $bar->advance();
        }
    }

    /**
     * Crée ou met à jour un commentaire.
     */
    private function importComment(array $wpComment): void
    {
        $wpCommentId = (int) ($wpComment['id'] ?? 0);
        $wpPostId = (int) ($wpComment['post'] ?? 0);

        if (!$wpCommentId || !$wpPostId) {
            $this->skipped++;
            return;
        }

        $publicationId = $this->publicationMap[$wpPostId] ?? null;

        if (!$publicationId) {
            $this->skipped++;
            return;
        }

        $content = $wpComment['content']['rendered'] ?? '';

        $content = trim(
            html_entity_decode(
                strip_tags($content),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        );

        if ($content === '') {
            $this->skipped++;
            return;
        }

        $wpParentId = (int) ($wpComment['parent'] ?? 0);

        $parentId = $wpParentId > 0
            ? ($this->commentMap[$wpParentId] ?? null)
            : null;

        $data = [
            'publication_id' => $publicationId,
            'user_id' => null,
            'parent_id' => $parentId,
            'full_name' => $wpComment['author_name'] ?? 'Visiteur',
            'email' => $wpComment['author_email'] ?? null,
            'comment' => $content,
            'status' => 'approved',
        ];

        DB::transaction(function () use ($wpCommentId, $data) {
            /*
             * Le schéma actuel de Comment ne possède pas wp_comment_id.
             * On utilise donc une recherche provisoire par publication,
             * auteur et contenu.
             */
            $comment = Comment::query()
                ->where('publication_id', $data['publication_id'])
                ->where('comment', $data['comment'])
                ->where('full_name', $data['full_name'])
                ->first();

            if ($comment) {
                $comment->update($data);
                $this->updated++;
            } else {
                $comment = Comment::create($data);
                $this->created++;
            }

            $this->commentMap[$wpCommentId] = $comment->id;
        });
    }

    /**
     * Affiche le bilan.
     */
    private function displaySummary(int $totalComments): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('          BILAN DES COMMENTAIRES');
        $this->command->info('==============================================');

        $this->command->table(
            ['Indicateur', 'Nombre'],
            [
                ['Commentaires récupérés', $totalComments],
                ['Commentaires créés', $this->created],
                ['Commentaires mis à jour', $this->updated],
                ['Commentaires ignorés', $this->skipped],
                ['Erreurs', $this->errors],
            ]
        );

        $this->command->info('Importation des commentaires terminée.');
    }
}
