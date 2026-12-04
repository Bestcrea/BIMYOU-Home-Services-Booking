<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemoveCateringMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_11_26_000001_remove_catering_category.php');
        $migration->up();
    }

    public function test_unused_catering_category_and_its_specialisms_are_removed(): void
    {
        $parent = ServiceCategory::factory()->create(['name' => 'Catering & Food Services', 'slug' => 'catering-food-services']);
        ServiceCategory::factory()->create(['name' => 'Catering', 'slug' => 'catering-catering', 'parent_id' => $parent->id]);
        $keep = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        $this->runMigration();

        $this->assertSame(0, ServiceCategory::query()->where('slug', 'like', 'catering-%')->count());
        $this->assertSame(0, ServiceCategory::query()->where('slug', 'catering-food-services')->count());
        $this->assertNotNull(ServiceCategory::query()->find($keep->id));
    }

    public function test_running_it_without_the_category_does_nothing(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        $this->runMigration();

        $this->assertSame(1, ServiceCategory::query()->count());
    }

    public function test_plan_descriptions_are_reworded_only_when_unchanged(): void
    {
        $base = ['audience' => 'client', 'price_minor' => 0, 'features' => json_encode([]), 'is_featured' => false, 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()];
        DB::table('plans')->insert($base + ['slug' => 'client', 'name' => 'Client', 'description' => 'For homeowners who book services and catering.']);
        DB::table('plans')->insert([...$base, 'slug' => 'custom', 'name' => 'Custom', 'description' => 'Edited by the admin.', 'audience' => 'professional']);

        $this->runMigration();

        $this->assertSame('For homeowners who book services.', DB::table('plans')->where('slug', 'client')->value('description'));
        $this->assertSame('Edited by the admin.', DB::table('plans')->where('slug', 'custom')->value('description'));
    }
}
