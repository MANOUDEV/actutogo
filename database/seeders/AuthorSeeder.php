<?php
namespace Database\Seeders;

use App\Models\Author;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('          INITIALISATION DES AUTEURS');
        $this->command->info('==============================================');

        $authors = [
            [
                'wp_author_id' => 1,
                'user_id' => null,
                'first_name' => 'Kossi',
                'last_name' => 'Mensah',
                'full_name' => 'Kossi Mensah',
                'author_name' => 'Togo news',
                'address' => 'Lomé, Togo',
                'slug' => 'togo-news',
                'is_active' => true,
            ],
            [
                'wp_author_id' => 10,
                'user_id' => null,
                'first_name' => 'Emmanuel',
                'last_name' => 'Adjovi',
                'full_name' => 'Emmanuel Adjovi',
                'author_name' => 'delomepub',
                'address' => 'Adidogomé, Lomé, Togo',
                'slug' => 'de-lome-pub',
                'is_active' => true,
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($authors));
        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        DB::transaction(function () use (
            $authors,
            &$created,
            &$updated,
            &$restored,
            $bar
        ) {
            foreach ($authors as $data) {
                $author = Author::withTrashed()
                    ->where('wp_author_id', $data['wp_author_id'])
                    ->first();

                if (!$author) {
                    $author = Author::withTrashed()
                        ->where('slug', $data['slug'])
                        ->first();
                }

                if ($author) {
                    if ($author->trashed()) {
                        $author->restore();
                        $restored++;
                    }

                    $author->update($data);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Auteur mis à jour : ' . $data['author_name']);
                } else {
                    Author::create($data);

                    $created++;

                    $this->command->newLine();
                    $this->command->info('Auteur créé : ' . $data['author_name']);
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Auteurs créés : ' . $created);
        $this->command->info('Auteurs mis à jour : ' . $updated);
        $this->command->info('Auteurs restaurés : ' . $restored);
        $this->command->info('Total traité : ' . count($authors));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
