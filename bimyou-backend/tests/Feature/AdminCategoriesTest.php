<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Categories;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_the_page_renders_for_staff(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbing Test', 'slug' => 'plumbing-test']);

        $this->get('/admin/categories')->assertOk()->assertSee('Plumbing Test');
    }

    public function test_a_category_is_created_with_a_slug_made_from_its_name(): void
    {
        Livewire::test(Categories::class)
            ->call('create')
            ->set('name', 'Garden Care')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('service_categories', ['name' => 'Garden Care', 'slug' => 'garden-care']);
    }

    public function test_slugs_must_be_unique(): void
    {
        ServiceCategory::factory()->create(['slug' => 'taken']);

        Livewire::test(Categories::class)
            ->call('create')
            ->set('name', 'Other')
            ->set('slug', 'taken')
            ->call('save')
            ->assertHasErrors(['slug']);
    }

    public function test_a_category_is_edited_and_can_get_a_parent(): void
    {
        $parent = ServiceCategory::factory()->create(['parent_id' => null]);
        $child = ServiceCategory::factory()->create(['parent_id' => null, 'name' => 'Old']);

        Livewire::test(Categories::class)
            ->call('edit', $child->id)
            ->set('name', 'Renamed')
            ->set('parent_id', $parent->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Renamed', $child->fresh()->name);
        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_a_category_cannot_be_its_own_parent(): void
    {
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        Livewire::test(Categories::class)
            ->call('edit', $category->id)
            ->set('parent_id', $category->id)
            ->call('save')
            ->assertHasErrors(['parent_id']);
    }

    public function test_an_unused_category_is_deleted(): void
    {
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        Livewire::test(Categories::class)->call('delete', $category->id);

        $this->assertDatabaseMissing('service_categories', ['id' => $category->id]);
    }

    public function test_a_category_with_sub_categories_is_kept(): void
    {
        $parent = ServiceCategory::factory()->create(['parent_id' => null]);
        ServiceCategory::factory()->create(['parent_id' => $parent->id]);

        Livewire::test(Categories::class)->call('delete', $parent->id);

        $this->assertDatabaseHas('service_categories', ['id' => $parent->id]);
    }

    public function test_the_real_estate_category_is_protected(): void
    {
        $realEstate = ServiceCategory::factory()->create([
            'name' => ServiceCategory::REAL_ESTATE_NAME,
            'slug' => ServiceCategory::REAL_ESTATE_SLUG,
            'parent_id' => null,
        ]);

        Livewire::test(Categories::class)->call('delete', $realEstate->id);

        $this->assertDatabaseHas('service_categories', ['id' => $realEstate->id]);
    }

    public function test_the_list_can_be_searched_and_exported(): void
    {
        ServiceCategory::factory()->create(['name' => 'Roofing Pros', 'slug' => 'roofing-pros']);
        ServiceCategory::factory()->create(['name' => 'Painting Pros', 'slug' => 'painting-pros']);

        // (The parent filter lists every category, so the check is made on the table rows.)
        $component = Livewire::test(Categories::class)->set('search', 'roof');

        $names = $component->viewData('categories')->pluck('name')->all();
        $this->assertContains('Roofing Pros', $names);
        $this->assertNotContains('Painting Pros', $names);

        $component->call('exportCsv')->assertFileDownloaded();
    }

    public function test_categories_are_imported_from_csv_without_deleting_anything(): void
    {
        $existing = ServiceCategory::factory()->create(['name' => 'Old Name', 'slug' => 'plumbing', 'parent_id' => null]);
        $untouched = ServiceCategory::factory()->create(['slug' => 'untouched']);

        $csv = "name,slug,icon,parent_slug\n"
            ."Plumbing,plumbing,,\n"
            ."Leak repair,plumbing-leak-repair,,plumbing\n"
            ."Broken,broken-child,,nope\n";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);

        $component = Livewire::test(Categories::class)->set('importFile', $file)->call('import');

        $report = $component->get('importReport');
        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['updated']);
        $this->assertCount(1, $report['errors']);
        $this->assertSame('Plumbing', $existing->fresh()->name);
        $this->assertDatabaseHas('service_categories', ['slug' => 'plumbing-leak-repair', 'parent_id' => $existing->id]);
        $this->assertDatabaseHas('service_categories', ['id' => $untouched->id]);
    }
}
