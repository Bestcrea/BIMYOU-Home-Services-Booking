<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    /**
     * Two demo messages for the admin inbox. Never runs in production. Safe to run again.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('ContactMessageSeeder creates demo data and must not run in production.');
        }

        ContactMessage::query()->firstOrCreate(
            ['email' => 'demo.partner@example.com'],
            [
                'name' => 'Nadia Partenaire',
                'subject' => 'Partenariat',
                'message' => 'Bonjour, nous aimerions discuter d\'un partenariat avec BIMYON.',
                'locale' => 'fr',
            ],
        );

        ContactMessage::query()->firstOrCreate(
            ['email' => 'demo.client@example.com'],
            [
                'name' => 'Omar Client',
                'phone' => '+212600000000',
                'subject' => 'Question sur un paiement',
                'message' => 'Bonjour, je souhaite comprendre comment fonctionne le paiement sécurisé.',
                'locale' => 'fr',
            ],
        );
    }
}
