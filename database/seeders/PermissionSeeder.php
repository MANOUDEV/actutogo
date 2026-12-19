<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       INITIALISATION DES PERMISSIONS');
        $this->command->info('==============================================');

        $modules = [
            'users' => 'Utilisateurs',
            'roles' => 'Rôles',
            'permissions' => 'Permissions',
            'newsletters' => 'Newsletters',
            'contacts' => 'Contacts',
            'categories' => 'Catégories',
            'tags' => 'Tags',
            'authors' => 'Auteurs',
            'publication_types' => 'Types de publication',
            'media_types' => 'Types de médias',
            'media_files' => 'Fichiers médias',
        ];

        $actions = [
            'view' => 'Voir',
            'create' => 'Ajouter',
            'update' => 'Modifier',
            'delete' => 'Supprimer',
        ];

        $permissions = [];

        foreach ($modules as $module => $moduleName) {
            foreach ($actions as $action => $actionName) {
                $permissions[] = [
                    'name' => $actionName . ' ' . strtolower($moduleName),
                    'slug' => $module . '.' . $action,
                    'permission_type' => 1,
                    'description' => $actionName . ' les ' . strtolower($moduleName) . '.',
                    'is_active' => true,
                ];
            }
        }

        $permissions[] = [
            'name' => 'Consulter les publications',
            'slug' => 'publications.view',
            'permission_type' => 1,
            'description' => 'Permet de consulter les publications.',
            'is_active' => true,
        ];

        $permissions[] = [
            'name' => 'Liker les publications',
            'slug' => 'publications.like',
            'permission_type' => 1,
            'description' => 'Permet d’aimer les publications.',
            'is_active' => true,
        ];

        $permissions[] = [
            'name' => 'Commenter les publications',
            'slug' => 'publications.comment',
            'permission_type' => 1,
            'description' => 'Permet de commenter les publications.',
            'is_active' => true,
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($permissions));

        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        foreach ($permissions as $data) {
            $permission = Permission::withTrashed()
                ->where('slug', $data['slug'])
                ->first();

            if ($permission) {
                if ($permission->trashed()) {
                    $permission->restore();
                    $restored++;
                }

                $permission->update($data);

                $updated++;

                $this->command->newLine();
                $this->command->info(
                    'Mis à jour : ' . $data['name']
                );
            } else {
                Permission::create($data);

                $created++;

                $this->command->newLine();
                $this->command->info(
                    'Créé : ' . $data['name']
                );
            }

            $bar->advance();
        }

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('          RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Modules traités : ' . count($modules));
        $this->command->info('Permissions prévues : ' . count($permissions));
        $this->command->info('Permissions créées : ' . $created);
        $this->command->info('Permissions mises à jour : ' . $updated);
        $this->command->info('Permissions restaurées : ' . $restored);
        $this->command->info('Total traité : ' . ($created + $updated));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
