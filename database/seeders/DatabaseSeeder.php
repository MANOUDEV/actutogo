<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==================================================');
        $this->command->info('       INITIALISATION GÉNÉRALE DE LA BASE');
        $this->command->info('==================================================');

        $seeders = [
            RoleSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            NewsletterSeeder::class,
            ContactSeeder::class,
            AuthorSeeder::class,
            PublicationTypeSeeder::class,
            MediaTypeSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            MediaFileSeeder::class,
            PublicationSeeder::class,
            CommentSeeder::class,
        ];

        foreach ($seeders as $seeder) {
            $this->command->newLine();
            $this->command->info('Exécution : ' . class_basename($seeder));

            $this->call($seeder);
        }

        $this->command->newLine(2);
        $this->command->info('==================================================');
        $this->command->info('       INITIALISATION GÉNÉRALE TERMINÉE');
        $this->command->info('==================================================');
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==================================================');
    }
}
