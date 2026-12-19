<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       INITIALISATION DES UTILISATEURS');
        $this->command->info('==============================================');

        $defaultPassword = env('SEED_DEFAULT_PASSWORD', 'ChangeMe@2026!');

        $users = [
            [
                'first_name' => 'Emmanuel',
                'last_name' => 'Admin',
                'username' => 'admin',
                'email' => 'admin@example.test',
                'role_slug' => 'administrateur',
                'is_active' => true,
                'permission_profile' => 'admin',
            ],
            [
                'first_name' => 'Jean',
                'last_name' => 'Publicateur',
                'username' => 'publicateur',
                'email' => 'publicateur@example.test',
                'role_slug' => 'publicateur-articles',
                'is_active' => true,
                'permission_profile' => 'publisher',
            ],
            [
                'first_name' => 'Paul',
                'last_name' => 'Visiteur',
                'username' => 'visiteur',
                'email' => 'visiteur@example.test',
                'role_slug' => 'visiteur',
                'is_active' => true,
                'permission_profile' => 'visitor',
            ],
        ];

        $restrictedPublisherPermissions = [
            'categories.create',
            'publication_types.create',
            'media_types.create',
        ];

        $visitorPermissions = [
            'publications.view',
            'publications.like',
            'publications.comment',
            'newsletters.create',
            'contacts.create',
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($users));

        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;
        $permissionsAttached = 0;
        $permissionsRestored = 0;
        $permissionsDisabled = 0;

        DB::transaction(function () use (
            $users,
            $defaultPassword,
            $restrictedPublisherPermissions,
            $visitorPermissions,
            &$created,
            &$updated,
            &$restored,
            &$permissionsAttached,
            &$permissionsRestored,
            &$permissionsDisabled,
            $bar
        ) {
            foreach ($users as $data) {
                $role = Role::where('slug', $data['role_slug'])->first();

                if (!$role) {
                    throw new RuntimeException(
                        'Le rôle "' . $data['role_slug'] . '" est introuvable.'
                    );
                }

                $user = User::withTrashed()
                    ->where('email', $data['email'])
                    ->first();

                if ($user) {
                    if ($user->trashed()) {
                        $user->restore();
                        $restored++;
                    }

                    $user->update([
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                        'full_name' => $data['first_name'] . ' ' . $data['last_name'],
                        'username' => $data['username'],
                        'password' => $defaultPassword,
                        'role_id' => $role->id,
                        'is_active' => $data['is_active'],
                    ]);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Utilisateur mis à jour : ' . $data['username']);
                } else {
                    $user = User::create([
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                        'full_name' => $data['first_name'] . ' ' . $data['last_name'],
                        'username' => $data['username'],
                        'email' => $data['email'],
                        'password' => $defaultPassword,
                        'role_id' => $role->id,
                        'is_active' => $data['is_active'],
                    ]);

                    $created++;

                    $this->command->newLine();
                    $this->command->info('Utilisateur créé : ' . $data['username']);
                }

                $permissionsQuery = Permission::where('is_active', true);

                if ($data['permission_profile'] === 'publisher') {
                    $permissionsQuery->whereNotIn(
                        'slug',
                        $restrictedPublisherPermissions
                    );
                }

                if ($data['permission_profile'] === 'visitor') {
                    $permissionsQuery->whereIn('slug', $visitorPermissions);

                    $foundSlugs = (clone $permissionsQuery)
                        ->pluck('slug')
                        ->all();

                    $missingPermissions = array_diff(
                        $visitorPermissions,
                        $foundSlugs
                    );

                    if (!empty($missingPermissions)) {
                        throw new RuntimeException(
                            'Permissions manquantes pour le visiteur : ' .
                                implode(', ', $missingPermissions) .
                                '. Vérifie ton PermissionSeeder.'
                        );
                    }
                }

                $permissions = $permissionsQuery->get();

                $permissionIds = $permissions->pluck('id')->all();

                $existingPivotRows = DB::table('user_permission')
                    ->where('user_id', $user->id)
                    ->get()
                    ->keyBy('permission_id');

                foreach ($permissions as $permission) {
                    $existingPivot = $existingPivotRows->get($permission->id);

                    if ($existingPivot) {
                        if ($existingPivot->deleted_at !== null) {
                            DB::table('user_permission')
                                ->where('user_id', $user->id)
                                ->where('permission_id', $permission->id)
                                ->update([
                                    'deleted_at' => null,
                                    'updated_at' => now(),
                                ]);

                            $permissionsRestored++;
                        }
                    } else {
                        DB::table('user_permission')->insert([
                            'user_id' => $user->id,
                            'permission_id' => $permission->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'deleted_at' => null,
                        ]);

                        $permissionsAttached++;
                    }
                }

                $disabledQuery = DB::table('user_permission')
                    ->where('user_id', $user->id)
                    ->whereNull('deleted_at');

                if (!empty($permissionIds)) {
                    $disabledQuery->whereNotIn('permission_id', $permissionIds);
                }

                $permissionsDisabled += $disabledQuery->count();

                $disabledQuery->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->command->newLine();
                $this->command->info(
                    'Permissions attribuées à ' . $data['username'] . ' : ' .
                        count($permissionIds)
                );

                $bar->advance();
            }
        });

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Utilisateurs créés : ' . $created);
        $this->command->info('Utilisateurs mis à jour : ' . $updated);
        $this->command->info('Utilisateurs restaurés : ' . $restored);
        $this->command->info('Permissions nouvellement liées : ' . $permissionsAttached);
        $this->command->info('Permissions restaurées : ' . $permissionsRestored);
        $this->command->info('Anciennes permissions désactivées : ' . $permissionsDisabled);
        $this->command->info('Total utilisateurs traités : ' . count($users));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
