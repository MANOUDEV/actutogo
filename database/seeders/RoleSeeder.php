<?php
namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('        INITIALISATION DES RÔLES');
        $this->command->info('==============================================');

        $roles = [
            [
                'name' => 'Administrateur',
                'slug' => 'administrateur',
                'role_type' => 1,
                'description' => 'Accès complet à toutes les fonctionnalités de la plateforme.',
                'is_active' => true,
            ],
            [
                'name' => 'Publicateur d’articles',
                'slug' => 'publicateur-articles',
                'role_type' => 2,
                'description' => 'Gestion des contenus éditoriaux et des médias.',
                'is_active' => true,
            ],
            [
                'name' => 'Visiteur',
                'slug' => 'visiteur',
                'role_type' => 3,
                'description' => 'Utilisateur disposant uniquement des accès publics.',
                'is_active' => true,
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($roles));

        $bar->start();

        $created = 0;
        $updated = 0;

        foreach ($roles as $data) {
            $role = Role::withTrashed()
                ->where('slug', $data['slug'])
                ->first();

            if ($role) {
                $wasDeleted = $role->trashed();

                if ($wasDeleted) {
                    $role->restore();
                }

                $role->update($data);

                $updated++;

                $this->command->newLine();
                $this->command->info('Mis à jour : ' . $data['name']);
            } else {
                Role::create($data);

                $created++;

                $this->command->newLine();
                $this->command->info('Créé : ' . $data['name']);
            }

            $bar->advance();
        }

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Rôles créés : ' . $created);
        $this->command->info('Rôles mis à jour : ' . $updated);
        $this->command->info('Total traité : ' . count($roles));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
