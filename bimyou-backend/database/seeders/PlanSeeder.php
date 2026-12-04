<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PlanAudience;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the three default plans. No subscription prices are invented:
     * set real prices from the admin panel (Plans). Existing plans are left
     * untouched so prices edited by an admin are never overwritten.
     */
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'client',
                'audience' => PlanAudience::Client,
                'name' => 'Client',
                'description' => 'For homeowners who book services.',
                'price_minor' => 0,
                'features' => [
                    'Browse verified professionals',
                    'Book and chat in the app',
                    'Pay securely once the job is done',
                    'Leave and read reviews',
                ],
                'is_featured' => false,
                'sort_order' => 1,
            ],
            [
                'slug' => 'professional',
                'audience' => PlanAudience::Professional,
                'name' => 'Professional',
                'description' => 'For tradespeople who want new clients.',
                'price_minor' => null,
                'features' => [
                    'Public verified profile',
                    'Receive booking requests',
                    'Get paid securely',
                    'Manage your services and prices',
                    'Publish properties and land for sale or rent',
                ],
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'business',
                'audience' => PlanAudience::Business,
                'name' => 'Business',
                'description' => 'For agencies and companies with several professionals or listings.',
                'price_minor' => null,
                'price_note' => 'On request',
                'features' => [
                    'Several professionals under one account',
                    'Larger property listing volume',
                    'Priority support',
                    'Custom terms',
                ],
                'is_featured' => false,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->firstOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
