<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\MediaType;
use App\Models\Publication;
use App\Models\PublicationType;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PublicationSeeder extends Seeder
{
    private string $apiUrl;

    private int $adminUserId;
    private int $articleTypeId;

    private array $categoryMap = [];
    private array $tagMap = [];
    private array $authorMap = [];
    private array $mediaMap = [];
    private array $mediaTypeMap = [];

    private int $created = 0;
    private int $updated = 0;
    private int $restored = 0;
    private int $skipped = 0;
    private int $errors = 0;

    private int $mediaCreated = 0;
    private int $mediaUpdated = 0;
    private int $mediaRestored = 0;
    private int $mediaErrors = 0;

    public function run(): void
    {
        $this->apiUrl = rtrim(config('services.wordpress.api_url'), '/');

        if (!$this->apiUrl) {
            throw new \RuntimeException('URL de l’API WordPress non configurée.');
        }

        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       IMPORTATION DES PUBLICATIONS');
        $this->command->info('==============================================');

        $this->adminUserId = $this->resolveAdminUser();
        $this->articleTypeId = $this->resolveArticleType();
        $this->loadLocalRelations();

        $this->command->info('Connexion à WordPress...');
        $this->command->info('Récupération des publications WordPress...');

        $firstPage = $this->fetchPage(1);

        if (empty($firstPage['posts'])) {
            $this->command->warn('Aucune publication trouvée ou réponse vide.');
            return;
        }

        $totalPages = 10;
        $totalPosts = (int) ($firstPage['total_posts'] ?? count($firstPage['posts']));
        $posts = $firstPage['posts'];

        $this->command->info("Récupération des publications : page 1 / {$totalPages}");

        for ($page = 2; $page <= $totalPages; $page++) {
            $this->command->info("Récupération des publications : page {$page} / {$totalPages}");

            $pageData = $this->fetchPage($page);

            if (empty($pageData['posts'])) {
                $this->command->warn("La page {$page} est vide. Passage à la suivante.");
                continue;
            }

            $posts = array_merge($posts, $pageData['posts']);
        }

        $this->command->info('Publications récupérées : ' . count($posts));
        $this->command->info('Publications annoncées par WordPress : ' . $totalPosts);
        $this->command->newLine();

        $bar = $this->command->getOutput()->createProgressBar(count($posts));
        $bar->start();

        foreach ($posts as $post) {
            $this->processPagePost($post, $bar);
        }

        $bar->finish();
        $this->command->newLine(2);

        $this->displaySummary(count($posts), $totalPosts);
    }

    private function resolveAdminUser(): int
    {
        $role = Role::where('slug', 'administrateur')->first();

        if (!$role) {
            throw new \RuntimeException('Le rôle administrateur est introuvable.');
        }

        $user = User::where('role_id', $role->id)->first();

        if (!$user) {
            throw new \RuntimeException('Aucun utilisateur administrateur trouvé.');
        }

        return $user->id;
    }

    private function resolveArticleType(): int
    {
        $type = PublicationType::where('slug', 'article')->first();

        if (!$type) {
            $type = PublicationType::where('name', 'Article')->first();
        }

        if (!$type) {
            throw new \RuntimeException('Le type de publication Article est introuvable.');
        }

        return $type->id;
    }

    private function loadLocalRelations(): void
    {
        $this->command->info('Chargement des catégories, tags, auteurs et médias...');

        $this->categoryMap = Category::withTrashed()
            ->whereNotNull('wp_category_id')
            ->pluck('id', 'wp_category_id')
            ->toArray();

        $this->tagMap = Tag::withTrashed()
            ->whereNotNull('wp_tag_id')
            ->pluck('id', 'wp_tag_id')
            ->toArray();

        $this->authorMap = Author::withTrashed()
            ->whereNotNull('wp_author_id')
            ->pluck('id', 'wp_author_id')
            ->toArray();

        $this->mediaMap = MediaFile::withTrashed()
            ->whereNotNull('wp_media_id')
            ->pluck('id', 'wp_media_id')
            ->toArray();

        $this->mediaTypeMap = MediaType::query()
            ->pluck('id', 'slug')
            ->toArray();

        $this->command->info('Relations locales chargées.');
    }

    private function fetchPage(int $page): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(120)
                ->retry(3, 2000)
                ->get($this->apiUrl . '/posts', [
                    'per_page' => 100,
                    'page' => $page,
                    '_embed' => true,
                ]);

            if ($response->status() === 400) {
                $this->command->warn("Page {$page} inexistante ou invalide.");

                return [
                    'posts' => [],
                    'total_pages' => 1,
                    'total_posts' => 0,
                ];
            }

            $response->throw();

            return [
                'posts' => $response->json() ?? [],
                'total_pages' => (int) $response->header('X-WP-TotalPages', 1),
                'total_posts' => (int) $response->header('X-WP-Total', 0),
            ];
        } catch (Throwable $e) {
            Log::error('Erreur récupération WordPress', [
                'page' => $page,
                'message' => $e->getMessage(),
            ]);

            $this->command->error("Erreur lors de la récupération de la page {$page}.");

            return [
                'posts' => [],
                'total_pages' => 1,
                'total_posts' => 0,
            ];
        }
    }

    private function processPagePost(array $post, $bar): void
    {
        try {
            $this->processPublication($post);
        } catch (Throwable $e) {
            $this->errors++;

            Log::error('Erreur importation publication WordPress', [
                'wp_post_id' => $post['id'] ?? null,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        } finally {
            $bar->advance();
        }
    }

    private function processPublication(array $post): void
    {
        if (
            empty($post['id'])
            || empty($post['title']['rendered'])
            || !isset($post['content']['rendered'])
        ) {
            $this->skipped++;
            return;
        }

        $wpPostId = (int) $post['id'];

        $title = html_entity_decode(
            $post['title']['rendered'],
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $content = $post['content']['rendered'] ?? '';
        $excerpt = $post['excerpt']['rendered'] ?? '';

        $cleanContent = $this->cleanHtml($content);
        $cleanExcerpt = $this->cleanHtml($excerpt);

        $wpAuthorId = (int) ($post['author'] ?? 0);
        $authorId = $this->authorMap[$wpAuthorId] ?? null;

        $featuredMediaId = (int) ($post['featured_media'] ?? 0);

        $coverMedia = $featuredMediaId > 0
            ? $this->resolveMedia($featuredMediaId)
            : null;

        if (
            $coverMedia
            && !str_starts_with($coverMedia->mime_type ?? '', 'image/')
        ) {
            $coverMedia = null;
        }

        $coverMediaId = $coverMedia?->id;

        $viewsCount = random_int(500, 15000);
        $likesCount = random_int(50, min(500, $viewsCount - 1));
        $commentsCount = random_int(5, min(100, $likesCount - 1));
        $sharesCount = random_int(1, min(50, $commentsCount - 1));

        $data = [
            'wp_post_id' => $wpPostId,
            'title' => $title,
            'short_title' => Str::limit($title, 120),
            'content' => $content,
            'excerpt' => $cleanExcerpt,
            'short_content' => Str::limit($cleanContent, 500),
            'source' => $post['link'] ?? null,
            'status' => $post['status'] ?? 'draft',
            'views_count' => $viewsCount,
            'likes_count' => $likesCount,
            'comments_count' => $commentsCount,
            'shares_count' => $sharesCount,
            'published_at' => !empty($post['date'])
                ? Carbon::parse($post['date'])
                : null,
            'publication_type_id' => $this->articleTypeId,
            'cover_media_id' => $coverMediaId,
            'user_id' => $this->adminUserId,
            'author_id' => $authorId,
        ];

        DB::transaction(function () use ($wpPostId, $data, $post) {
            $publication = Publication::withTrashed()
                ->where('wp_post_id', $wpPostId)
                ->first();

            if ($publication) {
                $wasDeleted = $publication->trashed();

                if ($wasDeleted) {
                    $publication->restore();
                }

                $publication->update($data);

                $this->syncCategories($publication, $post);
                $this->syncTags($publication, $post);
                $this->syncMediaFiles($publication, $post);

                if ($wasDeleted) {
                    $this->restored++;
                } else {
                    $this->updated++;
                }

                return;
            }

            $publication = Publication::create($data);

            $this->syncCategories($publication, $post);
            $this->syncTags($publication, $post);
            $this->syncMediaFiles($publication, $post);

            $this->created++;
        });
    }

    private function resolveMedia(int $wpMediaId): ?MediaFile
    {
        if ($wpMediaId <= 0) {
            return null;
        }

        $localId = $this->mediaMap[$wpMediaId] ?? null;

        if ($localId) {
            $media = MediaFile::withTrashed()->find($localId);

            if ($media) {
                if ($media->trashed()) {
                    $media->restore();
                    $this->mediaRestored++;
                }

                return $media;
            }

            unset($this->mediaMap[$wpMediaId]);
        }

        $media = MediaFile::withTrashed()
            ->where('wp_media_id', $wpMediaId)
            ->first();

        if ($media) {
            if ($media->trashed()) {
                $media->restore();
                $this->mediaRestored++;
            }

            $this->mediaMap[$wpMediaId] = $media->id;

            return $media;
        }

        $wpMedia = $this->fetchWordPressMedia($wpMediaId);

        if (!$wpMedia) {
            $this->mediaErrors++;

            Log::warning('Média WordPress introuvable ou inaccessible', [
                'wp_media_id' => $wpMediaId,
            ]);

            return null;
        }

        $mediaTypeId = $this->resolveMediaTypeId(
            $wpMedia['mime_type'] ?? '',
            $wpMedia['media_type'] ?? ''
        );

        $sourceUrl = $wpMedia['source_url'] ?? null;
        $mediaDetails = $wpMedia['media_details'] ?? [];
        $filePath = $mediaDetails['file'] ?? null;

        $originalName = $filePath
            ? basename($filePath)
            : ($sourceUrl
                ? basename(parse_url($sourceUrl, PHP_URL_PATH) ?: '')
                : null);

        $title = $this->cleanHtml($wpMedia['title']['rendered'] ?? '');
        $caption = $this->cleanHtml($wpMedia['caption']['rendered'] ?? '');
        $description = $this->cleanHtml($wpMedia['description']['rendered'] ?? '');

        $metadata = $mediaDetails;

        if (isset($mediaDetails['sizes'])) {
            $metadata['sizes'] = $mediaDetails['sizes'];
        }

        $data = [
            'wp_media_id' => $wpMediaId,
            'wp_post_id' => $wpMedia['post'] ?? null,
            'wp_author_id' => $wpMedia['author'] ?? null,
            'media_type_id' => $mediaTypeId,
            'user_id' => $this->adminUserId,
            'name' => $title !== ''
                ? $title
                : ($originalName ?: 'Média WordPress ' . $wpMediaId),
            'original_name' => $originalName,
            'slug' => $wpMedia['slug'] ?? Str::slug($title ?: 'media-' . $wpMediaId),
            'file_path' => $filePath,
            'file_url' => $sourceUrl,
            'mime_type' => $wpMedia['mime_type'] ?? null,
            'extension' => $originalName
                ? strtolower(pathinfo($originalName, PATHINFO_EXTENSION))
                : null,
            'size' => $mediaDetails['filesize'] ?? null,
            'alt_text' => $wpMedia['alt_text'] ?? null,
            'title' => $title !== '' ? $title : null,
            'caption' => $caption !== '' ? $caption : null,
            'description' => $description !== '' ? $description : null,
            'width' => $mediaDetails['width'] ?? null,
            'height' => $mediaDetails['height'] ?? null,
            'metadata' => $metadata ?: null,
            'is_external' => true,
            'is_active' => true,
        ];

        $media = MediaFile::withTrashed()
            ->where('wp_media_id', $wpMediaId)
            ->first();

        if ($media) {
            if ($media->trashed()) {
                $media->restore();
                $this->mediaRestored++;
            }

            $media->update($data);
            $this->mediaUpdated++;
        } else {
            $media = MediaFile::create($data);
            $this->mediaCreated++;
        }

        $this->mediaMap[$wpMediaId] = $media->id;

        return $media;
    }

    private function fetchWordPressMedia(int $wpMediaId): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(60)
                ->retry(3, 1500)
                ->get($this->apiUrl . '/media/' . $wpMediaId);

            if (!$response->successful()) {
                Log::warning('API média WordPress : réponse non réussie', [
                    'wp_media_id' => $wpMediaId,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();

            return is_array($data) && !empty($data['id'])
                ? $data
                : null;
        } catch (Throwable $e) {
            Log::error('Erreur API média WordPress', [
                'wp_media_id' => $wpMediaId,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function resolveMediaTypeId(string $mimeType, string $wpMediaType): int
    {
        $type = match (true) {
            str_starts_with($mimeType, 'image/') => 'image',
            str_starts_with($mimeType, 'video/') => 'video',
            str_starts_with($mimeType, 'audio/') => 'audio',
            default => 'document',
        };

        if (in_array($wpMediaType, ['image', 'video', 'audio'], true)) {
            $type = $wpMediaType;
        }

        if (isset($this->mediaTypeMap[$type])) {
            return (int) $this->mediaTypeMap[$type];
        }

        if (isset($this->mediaTypeMap['autre'])) {
            return (int) $this->mediaTypeMap['autre'];
        }

        throw new \RuntimeException(
            "Type de média '{$type}' introuvable dans media_types."
        );
    }

    private function syncCategories(Publication $publication, array $post): void
    {
        $categoryIds = [];

        foreach ($post['categories'] ?? [] as $wpCategoryId) {
            $localId = $this->categoryMap[(int) $wpCategoryId] ?? null;

            if ($localId) {
                $categoryIds[] = $localId;
            }
        }

        $publication->categories()->sync(
            array_values(array_unique($categoryIds))
        );
    }

    private function syncTags(Publication $publication, array $post): void
    {
        $tagIds = [];

        foreach ($post['tags'] ?? [] as $wpTagId) {
            $localId = $this->tagMap[(int) $wpTagId] ?? null;

            if ($localId) {
                $tagIds[] = $localId;
            }
        }

        $publication->tags()->sync(
            array_values(array_unique($tagIds))
        );
    }

    private function syncMediaFiles(Publication $publication, array $post): void
    {
        $content = $post['content']['rendered'] ?? '';
        $featuredMediaId = (int) ($post['featured_media'] ?? 0);

        preg_match_all('/wp-image-(\d+)/', $content, $matches);

        $wpMediaIds = array_values(array_unique(
            array_map('intval', $matches[1] ?? [])
        ));

        $wpMediaIds = array_values(array_filter(
            $wpMediaIds,
            fn($id) => $id !== $featuredMediaId
        ));

        $pivotData = [];
        $position = 0;

        foreach ($wpMediaIds as $wpMediaId) {
            $media = $this->resolveMedia($wpMediaId);

            if (!$media) {
                continue;
            }

            $pivotData[$media->id] = [
                'position' => $position,
                'is_featured' => false,
                'caption' => null,
            ];

            $position++;
        }

        $publication->mediaFiles()->sync($pivotData);
    }

    private function cleanHtml(?string $html): string
    {
        if (!$html) {
            return '';
        }

        return trim(html_entity_decode(
            strip_tags($html),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        ));
    }

    private function displaySummary(int $processed, int $totalPosts): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('          BILAN DE L IMPORTATION');
        $this->command->info('==============================================');

        $this->command->table(
            ['Indicateur', 'Nombre'],
            [
                ['Publications WordPress', $totalPosts],
                ['Publications parcourues', $processed],
                ['Publications créées', $this->created],
                ['Publications mises à jour', $this->updated],
                ['Publications restaurées', $this->restored],
                ['Publications ignorées', $this->skipped],
                ['Erreurs publications', $this->errors],
                ['Médias créés automatiquement', $this->mediaCreated],
                ['Médias actualisés', $this->mediaUpdated],
                ['Médias restaurés', $this->mediaRestored],
                ['Erreurs médias', $this->mediaErrors],
            ]
        );

        $this->command->info('Importation terminée.');
    }
}
