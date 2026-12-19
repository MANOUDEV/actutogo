<?php
namespace Database\Seeders;

use App\Models\MediaFile;
use App\Models\MediaType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MediaFileSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       SYNCHRONISATION DES FICHIERS MÉDIAS');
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
                'Compte administrateur introuvable. Exécute UserSeeder avant MediaFileSeeder.'
            );
        }

        $mediaTypes = MediaType::where('is_active', true)
            ->get()
            ->keyBy('slug');

        $requiredTypes = ['image', 'video', 'audio', 'document', 'autre'];

        foreach ($requiredTypes as $type) {
            if (!$mediaTypes->has($type)) {
                throw new RuntimeException(
                    'Type de média manquant : ' . $type .
                        '. Exécute MediaTypeSeeder avant MediaFileSeeder.'
                );
            }
        }

        try {
            $this->command->info('Connexion à WordPress...');

            $mediaFiles = $this->fetchMediaFiles($apiUrl);

            $this->command->info(
                'Fichiers médias récupérés : ' . count($mediaFiles)
            );

            $bar = $this->command->getOutput()
                ->createProgressBar(count($mediaFiles));

            $bar->start();

            $created = 0;
            $updated = 0;
            $restored = 0;
            $skipped = 0;

            DB::transaction(function () use (
                $mediaFiles,
                $admin,
                $mediaTypes,
                $bar,
                &$created,
                &$updated,
                &$restored,
                &$skipped
            ) {
                foreach ($mediaFiles as $item) {
                    if (
                        empty($item['id']) ||
                        empty($item['source_url']) ||
                        empty($item['mime_type'])
                    ) {
                        $skipped++;
                        $bar->advance();
                        continue;
                    }

                    $mimeType = strtolower($item['mime_type']);

                    $mediaTypeSlug = $this->resolveMediaType($mimeType);

                    $mediaType = $mediaTypes->get($mediaTypeSlug);

                    $mediaDetails = $item['media_details'] ?? [];

                    $originalName = $mediaDetails['file'] ?? null;

                    if (!$originalName) {
                        $originalName = basename(
                            parse_url($item['source_url'], PHP_URL_PATH)
                        );
                    }

                    $title = $this->cleanText(
                        $item['title']['rendered'] ?? ''
                    );

                    $name = $title ?: $originalName;

                    if (!$name) {
                        $name = 'Média WordPress ' . $item['id'];
                    }

                    $caption = $this->cleanText(
                        $item['caption']['rendered'] ?? ''
                    );

                    $description = $this->cleanText(
                        $item['description']['rendered'] ?? ''
                    );

                    $extension = pathinfo(
                        $originalName,
                        PATHINFO_EXTENSION
                    );

                    $data = [
                        'wp_media_id' => (int) $item['id'],
                        'wp_post_id' => !empty($item['post'])
                            ? (int) $item['post']
                            : null,
                        'wp_author_id' => !empty($item['author'])
                            ? (int) $item['author']
                            : null,
                        'media_type_id' => $mediaType->id,
                        'user_id' => $admin->id,
                        'name' => $name,
                        'original_name' => $originalName,
                        'slug' => $item['slug'] ?? null,
                        'file_path' => null,
                        'file_url' => $item['source_url'],
                        'mime_type' => $mimeType,
                        'file_extension' => $extension ?: null,
                        'file_size' => $mediaDetails['filesize'] ?? null,
                        'alt_text' => $this->cleanText(
                            $item['alt_text'] ?? ''
                        ),
                        'title' => $title ?: null,
                        'caption' => $caption ?: null,
                        'description' => $description ?: null,
                        'width' => $mediaDetails['width'] ?? null,
                        'height' => $mediaDetails['height'] ?? null,
                        'metadata' => [
                            'media_details' => $mediaDetails,
                            'source_url' => $item['source_url'],
                            'media_type' => $mediaTypeSlug,
                        ],
                        'is_external' => true,
                        'is_active' => true,
                    ];

                    $mediaFile = MediaFile::withTrashed()
                        ->where('wp_media_id', $item['id'])
                        ->first();

                    if ($mediaFile) {
                        if ($mediaFile->trashed()) {
                            $mediaFile->restore();
                            $restored++;
                        }

                        $mediaFile->update($data);
                        $updated++;
                    } else {
                        MediaFile::create($data);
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
            $this->command->info('Médias récupérés : ' . count($mediaFiles));
            $this->command->info('Médias créés : ' . $created);
            $this->command->info('Médias mis à jour : ' . $updated);
            $this->command->info('Médias restaurés : ' . $restored);
            $this->command->info('Médias ignorés : ' . $skipped);
            $this->command->info('Total traité : ' . ($created + $updated));
            $this->command->info('Téléchargement physique : NON');
            $this->command->info('Statut : SUCCÈS');
            $this->command->info('==============================================');
        } catch (Throwable $exception) {
            $this->command->newLine();
            $this->command->error(
                'Échec de la synchronisation des médias : ' .
                    $exception->getMessage()
            );

            throw $exception;
        }
    }

    private function fetchMediaFiles(string $apiUrl): array
    {
        $mediaFiles = [];
        $page = 1;
        $totalPages = null;

        do {
            $this->command->info(
                'Récupération des médias : page ' . $page .
                    ($totalPages ? ' / ' . $totalPages : '')
            );

            $response = Http::acceptJson()
                ->timeout(60)
                ->get($apiUrl . '/media', [
                    'per_page' => 100,
                    'page' => $page,
                ]);

            $response->throw();

            $items = $response->json();

            if (!is_array($items)) {
                throw new RuntimeException(
                    'Réponse invalide reçue depuis l’API des médias.'
                );
            }

            if ($totalPages === null) {
                $headerPages = $response->header('X-WP-TotalPages');

                $totalPages = $headerPages !== null
                    ? max(1, (int) $headerPages)
                    : null;
            }

            $mediaFiles = array_merge($mediaFiles, $items);

            if ($totalPages !== null) {
                $page++;
                $continue = $page <= $totalPages;
            } else {
                $continue = count($items) === 100;
                $page++;
            }
        } while ($continue);

        return $mediaFiles;
    }

    private function resolveMediaType(string $mimeType): string
    {
        if (Str::startsWith($mimeType, 'image/')) {
            return 'image';
        }

        if (Str::startsWith($mimeType, 'video/')) {
            return 'video';
        }

        if (Str::startsWith($mimeType, 'audio/')) {
            return 'audio';
        }

        if (
            Str::startsWith($mimeType, 'application/') ||
            Str::startsWith($mimeType, 'text/')
        ) {
            return 'document';
        }

        return 'autre';
    }

    private function cleanText(?string $value): string
    {
        return trim(html_entity_decode(
            strip_tags($value ?? ''),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        ));
    }
}
