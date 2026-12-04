<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Reference data (roles, categories) is safe everywhere. Demo accounts use
     * a well-known password and are never seeded in production; create the
     * first admin with `php artisan bimyou:create-admin` instead.
     */
    public function run(): void
    {
        $seeders = [
            RoleSeeder::class,
            ServiceCategorySeeder::class,
            PlanSeeder::class,
        ];

        if (! app()->environment('production')) {
            $seeders[] = DemoDataSeeder::class;
            $seeders[] = PropertySeeder::class;
            $seeders[] = ContactMessageSeeder::class;
        }

        $this->call($seeders);
    }
}
