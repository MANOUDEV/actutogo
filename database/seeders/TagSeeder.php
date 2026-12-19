<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('          SYNCHRONISATION DES TAGS');
        $this->command->info('==============================================');

        $apiUrl = rtrim(config('services.wordpress.api_url'), '/');

        if (!$apiUrl) {
            throw new RuntimeException('URL de l’API WordPress non configurée.');
        }

        $adminRole = Role::where('slug', 'administrateur')->first();

        $admin = $adminRole
            ? User::where('role_id', $adminRole->id)->first()
            : null;

        if (!$admin) {
            throw new RuntimeException(
                'Compte administrateur introuvable. Exécute UserSeeder avant TagSeeder.'
            );
        }

        try {
            $this->command->info('Connexion à WordPress...');
            $tags = $this->fetchTags($apiUrl);

            $this->command->info('Tags récupérés : ' . count($tags));

            $bar = $this->command->getOutput()
                ->createProgressBar(count($tags));

            $bar->start();

            $created = 0;
            $updated = 0;
            $restored = 0;
            $skipped = 0;

            DB::transaction(function () use (
                $tags,
                $admin,
                $bar,
                &$created,
                &$updated,
                &$restored,
                &$skipped
            ) {
                foreach ($tags as $item) {
                    if (
                        empty($item['id']) ||
                        empty($item['name']) ||
                        empty($item['slug'])
                    ) {
                        $skipped++;
                        $bar->advance();
                        continue;
                    }

                    $data = [
                        'wp_tag_id' => $item['id'],
                        'name' => html_entity_decode(
                            strip_tags($item['name']),
                            ENT_QUOTES | ENT_HTML5,
                            'UTF-8'
                        ),
                        'slug' => $item['slug'],
                        'description' => $this->cleanDescription(
                            $item['description'] ?? ''
                        ),
                        'user_id' => $admin->id,
                        'is_active' => true,
                    ];

                    $tag = Tag::withTrashed()
                        ->where('wp_tag_id', $item['id'])
                        ->first();

                    if (!$tag) {
                        $tag = Tag::withTrashed()
                            ->where('slug', $item['slug'])
                            ->first();
                    }

                    if ($tag) {
                        if ($tag->trashed()) {
                            $tag->restore();
                            $restored++;
                        }

                        $tag->update($data);
                        $updated++;
                    } else {
                        Tag::create($data);
                        $created++;
                    }

                    $bar->advance();
                }
            });

            $bar->finish();

            $this->command->newLine(2);
            $this->command->info('==============================================');
            $this->command->info('          RÉSUMÉ DE L’OPÉRATION');
            $this->command->info('==============================================');
            $this->command->info('Tags récupérés : ' . count($tags));
            $this->command->info('Tags créés : ' . $created);
            $this->command->info('Tags mis à jour : ' . $updated);
            $this->command->info('Tags restaurés : ' . $restored);
            $this->command->info('Tags ignorés : ' . $skipped);
            $this->command->info('Total traité : ' . ($created + $updated));
            $this->command->info('Statut : SUCCÈS');
            $this->command->info('==============================================');
        } catch (Throwable $exception) {
            $this->command->newLine();
            $this->command->error(
                'Échec de la synchronisation des tags : ' .
                    $exception->getMessage()
            );

            throw $exception;
        }
    }

    private function fetchTags(string $apiUrl): array
    {
        $tags = [];
        $page = 1;
        $totalPages = null;

        do {
            $this->command->info(
                'Récupération des tags : page ' . $page .
                    ($totalPages ? ' / ' . $totalPages : '')
            );

            $response = Http::acceptJson()
                ->timeout(30)
                ->get($apiUrl . '/tags', [
                    'per_page' => 100,
                    'page' => $page,
                ]);

            $response->throw();

            $items = $response->json();

            if (!is_array($items)) {
                throw new RuntimeException(
                    'Réponse invalide reçue depuis l’API des tags.'
                );
            }

            if ($totalPages === null) {
                $headerPages = $response->header('X-WP-TotalPages');
                $totalPages = $headerPages !== null
                    ? max(1, (int) $headerPages)
                    : null;
            }

            $tags = array_merge($tags, $items);

            if ($totalPages !== null) {
                $page++;
                $continue = $page <= $totalPages;
            } else {
                $continue = count($items) === 100;
                $page++;
            }
        } while ($continue);

        return $tags;
    }

    private function cleanDescription(?string $description): string
    {
        return trim(html_entity_decode(
            strip_tags($description ?? ''),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        ));
    }
}
