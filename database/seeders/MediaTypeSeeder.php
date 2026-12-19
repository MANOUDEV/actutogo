<?php

namespace Database\Seeders;

use App\Models\MediaType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MediaTypeSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       INITIALISATION DES TYPES DE FICHIERS');
        $this->command->info('==============================================');

        $admin = User::where('username', 'admin')->first();

        if (!$admin) {
            throw new RuntimeException('Le compte administrateur est introuvable.');
        }

        $mediaTypes = [
            [
                'name' => 'Image',
                'slug' => 'image',
                'description' => 'Fichiers image : JPEG, PNG, GIF, WebP, SVG et autres formats.',
            ],
            [
                'name' => 'Vidéo',
                'slug' => 'video',
                'description' => 'Fichiers vidéo : MP4, MOV, AVI, WebM et autres formats.',
            ],
            [
                'name' => 'Audio',
                'slug' => 'audio',
                'description' => 'Fichiers audio : MP3, WAV, OGG et autres formats.',
            ],
            [
                'name' => 'Document',
                'slug' => 'document',
                'description' => 'Documents PDF, Word, Excel et autres formats bureautiques.',
            ],
            [
                'name' => 'Autre',
                'slug' => 'autre',
                'description' => 'Tous les fichiers qui ne correspondent pas aux autres catégories.',
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($mediaTypes));
        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        DB::transaction(function () use (
            $mediaTypes,
            $admin,
            &$created,
            &$updated,
            &$restored,
            $bar
        ) {
            foreach ($mediaTypes as $data) {
                $mediaType = MediaType::withTrashed()
                    ->where('slug', $data['slug'])
                    ->first();

                $payload = array_merge($data, [
                    'user_id' => $admin->id,
                    'is_active' => true,
                ]);

                if ($mediaType) {
                    if ($mediaType->trashed()) {
                        $mediaType->restore();
                        $restored++;
                    }

                    $mediaType->update($payload);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Type mis à jour : ' . $data['name']);
                } else {
                    MediaType::create($payload);

                    $created++;

                    $this->command->newLine();
                    $this->command->info('Type créé : ' . $data['name']);
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Types créés : ' . $created);
        $this->command->info('Types mis à jour : ' . $updated);
        $this->command->info('Types restaurés : ' . $restored);
        $this->command->info('Total traité : ' . count($mediaTypes));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
