<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       SYNCHRONISATION DES CATÉGORIES');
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
                'Compte administrateur introuvable. Exécute UserSeeder avant CategorySeeder.'
            );
        }

        try {
            $this->command->info('Connexion à WordPress...');
            $categories = $this->fetchCategories($apiUrl);

            $this->command->info('Catégories récupérées : ' . count($categories));

            $bar = $this->command->getOutput()
                ->createProgressBar(count($categories));

            $bar->start();

            $created = 0;
            $updated = 0;
            $restored = 0;
            $skipped = 0;

            DB::transaction(function () use (
                $categories,
                $admin,
                $bar,
                &$created,
                &$updated,
                &$restored,
                &$skipped
            ) {
                foreach ($categories as $item) {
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
                        'wp_category_id' => $item['id'],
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

                    $category = Category::withTrashed()
                        ->where('wp_category_id', $item['id'])
                        ->first();

                    if (!$category) {
                        $category = Category::withTrashed()
                            ->where('slug', $item['slug'])
                            ->first();
                    }

                    if ($category) {
                        if ($category->trashed()) {
                            $category->restore();
                            $restored++;
                        }

                        $category->update($data);
                        $updated++;
                    } else {
                        Category::create($data);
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
            $this->command->info('Catégories récupérées : ' . count($categories));
            $this->command->info('Catégories créées : ' . $created);
            $this->command->info('Catégories mises à jour : ' . $updated);
            $this->command->info('Catégories restaurées : ' . $restored);
            $this->command->info('Catégories ignorées : ' . $skipped);
            $this->command->info('Total traité : ' . ($created + $updated));
            $this->command->info('Statut : SUCCÈS');
            $this->command->info('==============================================');
        } catch (Throwable $exception) {
            $this->command->newLine();
            $this->command->error(
                'Échec de la synchronisation des catégories : ' .
                    $exception->getMessage()
            );

            throw $exception;
        }
    }

    private function fetchCategories(string $apiUrl): array
    {
        $categories = [];
        $page = 1;
        $totalPages = null;

        do {
            $this->command->info(
                'Récupération des catégories : page ' . $page .
                    ($totalPages ? ' / ' . $totalPages : '')
            );

            $response = Http::acceptJson()
                ->timeout(30)
                ->get($apiUrl . '/categories', [
                    'per_page' => 100,
                    'page' => $page,
                ]);

            $response->throw();

            $items = $response->json();

            if (!is_array($items)) {
                throw new RuntimeException(
                    'Réponse invalide reçue depuis l’API des catégories.'
                );
            }

            if ($totalPages === null) {
                $headerPages = $response->header('X-WP-TotalPages');
                $totalPages = $headerPages !== null
                    ? max(1, (int) $headerPages)
                    : null;
            }

            $categories = array_merge($categories, $items);

            if ($totalPages !== null) {
                $page++;
                $continue = $page <= $totalPages;
            } else {
                $continue = count($items) === 100;
                $page++;
            }
        } while ($continue);

        return $categories;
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
