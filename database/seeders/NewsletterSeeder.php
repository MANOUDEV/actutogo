<?php

namespace Database\Seeders;

use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NewsletterSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       INITIALISATION DES NEWSLETTERS');
        $this->command->info('==============================================');

        $admin = User::where('username', 'admin')->first();

        if (!$admin) {
            throw new RuntimeException('Le compte administrateur est introuvable.');
        }

        $newsletters = [
            [
                'user_id' => $admin->id,
                'email' => $admin->email,
                'is_active' => true,
            ],
            [
                'user_id' => null,
                'email' => 'abonne@example.test',
                'is_active' => true,
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($newsletters));
        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        DB::transaction(function () use (
            $newsletters,
            &$created,
            &$updated,
            &$restored,
            $bar
        ) {
            foreach ($newsletters as $data) {
                $newsletter = Newsletter::withTrashed()
                    ->where('email', $data['email'])
                    ->first();

                if ($newsletter) {
                    if ($newsletter->trashed()) {
                        $newsletter->restore();
                        $restored++;
                    }

                    $newsletter->update($data);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Abonnement mis à jour : ' . $data['email']);
                } else {
                    Newsletter::create($data);

                    $created++;

                    $this->command->newLine();
                    $this->command->info('Abonnement créé : ' . $data['email']);
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Abonnements créés : ' . $created);
        $this->command->info('Abonnements mis à jour : ' . $updated);
        $this->command->info('Abonnements restaurés : ' . $restored);
        $this->command->info('Total traité : ' . count($newsletters));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
