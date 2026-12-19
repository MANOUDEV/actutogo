<?php
namespace Database\Seeders;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('       INITIALISATION DES CONTACTS');
        $this->command->info('==============================================');

        $publisher = User::where('username', 'publicateur')->first();

        if (!$publisher) {
            throw new RuntimeException('Le compte publicateur est introuvable.');
        }

        $contacts = [
            [
                'user_id' => null,
                'full_name' => 'Kossi Mensah',
                'email' => 'kossi.mensah@example.test',
                'subject' => 'Demande de renseignements',
                'message' => 'Bonjour, je souhaite obtenir des informations complémentaires sur votre plateforme.',
            ],
            [
                'user_id' => $publisher->id,
                'full_name' => null,
                'email' => null,
                'subject' => 'Proposition de publication',
                'message' => 'Bonjour, je souhaite vous proposer un sujet pour une prochaine publication.',
            ],
        ];

        $bar = $this->command->getOutput()->createProgressBar(count($contacts));
        $bar->start();

        $created = 0;
        $updated = 0;
        $restored = 0;

        DB::transaction(function () use (
            $contacts,
            &$created,
            &$updated,
            &$restored,
            $bar
        ) {
            foreach ($contacts as $data) {
                $query = Contact::withTrashed()
                    ->where('subject', $data['subject']);

                if ($data['user_id'] !== null) {
                    $query->where('user_id', $data['user_id']);
                } else {
                    $query->whereNull('user_id')
                        ->where('email', $data['email']);
                }

                $contact = $query->first();

                if ($contact) {
                    if ($contact->trashed()) {
                        $contact->restore();
                        $restored++;
                    }

                    $contact->update($data);

                    $updated++;

                    $this->command->newLine();
                    $this->command->info('Contact mis à jour : ' . $data['subject']);
                } else {
                    Contact::create($data);

                    $created++;

                    $this->command->newLine();
                    $this->command->info('Contact créé : ' . $data['subject']);
                }

                $bar->advance();
            }
        });

        $bar->finish();

        $this->command->newLine(2);
        $this->command->info('==============================================');
        $this->command->info('           RÉSUMÉ DE L’OPÉRATION');
        $this->command->info('==============================================');
        $this->command->info('Contacts créés : ' . $created);
        $this->command->info('Contacts mis à jour : ' . $updated);
        $this->command->info('Contacts restaurés : ' . $restored);
        $this->command->info('Total traité : ' . count($contacts));
        $this->command->info('Statut : SUCCÈS');
        $this->command->info('==============================================');
    }
}
