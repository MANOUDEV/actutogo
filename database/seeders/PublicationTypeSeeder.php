<?php

namespace Database\Seeders;

use App\Models\PublicationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PublicationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('    INITIALISATION DES TYPES DE PUBLICATION');
        $this->command->info('==============================================');

        $admin = User::where('username', 'admin')->first();

        if (!$admin) {
            throw new RuntimeException('Le compte administrateur est introuvable.');
        }

        $types = [
            [
                'name' => 'Article',
                'slug' => 'article',
                'description' => 'Publication éditoriale destinée à présenter une actualité ou une information.',
            ],
            [
                'name' => 'Vidéo',
                'slug' => 'video',
                'description' => 'Publication dont le contenu principal est une vidéo.',
            ],
            [
                'name' => 'Événement',
                'slug' => 'evenement',
                'description' => 'Publication annonçant un événement ou une activité.',
            ],
            [
                'name' => 'Publicité',
                'slug' => 'publicite',
                'description' => 'Publication destinée à promouvoir un produit, un service ou une marque.',
            ],
            [
                'name' => 'Annonce',
                'slug' => 'annonce',
                'description' => 'Publication destinée à diffuser une annonce au public.',
            ],
            [
                'name' => 'Alerte',
                'slug' => 'alerte',
                'description' => 'Publication destinée à signaler une information urgente ou importante.',
            ],
            [
                'name' => 'Info',
                'slug' => 'info',
                'description' => 'Publication courte destinée à communiquer une information.',
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($types));
        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        DB::transaction(function () use (
            $types,
            $admin,
            &$created,
            &$updated,
            &$restored,
            $bar
        ) {
            foreach ($types as $data) {
                $type = PublicationType::withTrashed()
                    ->where('slug', $data['slug'])
                    ->first();

                $payload = array_merge($data, [
                    'user_id' => $admin->id,
                    'is_active' => true,
                ]);

                if ($type) {
                    if ($type->trashed()) {
                        $type->restore();
                        $restored++;
                    }

                    $type->update($payload);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Type mis à jour : ' . $data['name']);
                } else {
                    PublicationType::create($payload);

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
        $this->command->info('Total traité : ' . count($types));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
