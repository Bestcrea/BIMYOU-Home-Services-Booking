<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A service with several photos, its own contact numbers and a price that the
 * client sees with the commission; the public catalogue sorts and shows details.
 */
class ServiceGalleryTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.platform_fee_pct' => 10]);
        Storage::fake(config('bimyou.uploads_disk'));

        $this->pro = User::factory()->tradesperson()->create(['phone' => '+212600000001']);
        $this->pro->assignRole('tradesperson');
        TradespersonProfile::factory()->for($this->pro)->create(['verification_status' => 'approved', 'city' => 'Rabat']);
        $this->category = ServiceCategory::factory()->create(['parent_id' => null]);
    }

    private function create(array $extra = []): \Illuminate\Testing\TestResponse
    {
        Sanctum::actingAs($this->pro);

        return $this->postJson('/api/v1/tradesperson/services', array_merge([
            'category_id' => $this->category->id,
            'title' => 'Installation électrique',
            'description' => 'Installation complète, mise aux normes et dépannage.',
            'price_type' => 'fixed',
            'base_price' => 10000,
            'address' => '5 rue Hassan',
            'city' => 'Rabat',
            'phone' => '+212611111111',
            'whatsapp' => '+212622222222',
            'availability' => 'Lundi au samedi, 8h-18h',
            'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)],
        ], $extra));
    }

    public function test_a_service_keeps_several_photos_contact_numbers_and_the_price_breakdown(): void
    {
        $response = $this->create()
            ->assertCreated()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.phone', '+212611111111')
            ->assertJsonPath('data.whatsapp', '+212622222222')
            ->assertJsonPath('data.availability', 'Lundi au samedi, 8h-18h')
            ->assertJsonPath('data.base_price', 10000)
            ->assertJsonPath('data.commission', 1000)
            ->assertJsonPath('data.total_price', 11000);

        $this->assertNotNull($response->json('data.cover_url'));
        $this->assertCount(2, TradespersonService::query()->firstOrFail()->images);
    }

    public function test_photos_can_be_added_and_removed_later(): void
    {
        $id = $this->create()->json('data.id');
        $imageId = $this->getJson('/api/v1/tradesperson/services')->json('data.0.images.0.id');

        $this->postJson("/api/v1/tradesperson/services/{$id}", [
            '_method' => 'PUT',
            'remove_image_ids' => [$imageId],
            'images' => [UploadedFile::fake()->image('c.jpg', 800, 600)],
            'whatsapp' => '+212633333333',
        ])
            ->assertOk()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.whatsapp', '+212633333333');

        $this->assertDatabaseMissing('service_images', ['id' => $imageId]);

        // More than eight photos are refused, and so is a wrong file.
        $this->postJson("/api/v1/tradesperson/services/{$id}", [
            '_method' => 'PUT',
            'images' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 200, 200), range(1, 9)),
        ])->assertStatus(422)->assertJsonValidationErrors(['images']);

        $this->postJson("/api/v1/tradesperson/services/{$id}", [
            '_method' => 'PUT',
            'images' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
        ])->assertStatus(422);
    }

    public function test_the_public_detail_shows_everything_a_client_needs(): void
    {
        $id = $this->create()->json('data.id');
        Review::factory()->count(2)->create(['tradesperson_id' => $this->pro->id]);

        $this->getJson("/api/v1/services/listings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Installation électrique')
            ->assertJsonPath('data.description', 'Installation complète, mise aux normes et dépannage.')
            ->assertJsonPath('data.total_price', 11000)
            ->assertJsonPath('data.phone', '+212611111111')
            ->assertJsonPath('data.whatsapp', '+212622222222')
            ->assertJsonPath('data.address', '5 rue Hassan')
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.tradesperson.reviews_count', 2);

        // Hidden services have no public page.
        $this->putJson("/api/v1/tradesperson/services/{$id}/status")->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson("/api/v1/services/listings/{$id}")->assertNotFound();
    }

    public function test_without_a_service_number_the_professionals_phone_is_used(): void
    {
        $id = $this->create(['phone' => null, 'whatsapp' => null])->json('data.id');

        $this->getJson("/api/v1/services/listings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.phone', '+212600000001')
            ->assertJsonPath('data.whatsapp', '+212600000001');
    }

    public function test_the_catalogue_sorts_by_price_and_rating(): void
    {
        $this->create(['title' => 'Cheap', 'base_price' => 5000]);
        // The factory draws a random rating: pin it so the ordering is deterministic.
        TradespersonProfile::query()->where('user_id', $this->pro->id)->update(['rating_avg' => 3.0, 'jobs_completed' => 1]);

        $other = User::factory()->tradesperson()->create();
        $other->assignRole('tradesperson');
        $profile = TradespersonProfile::factory()->for($other)->create(['verification_status' => 'approved', 'rating_avg' => 4.9, 'jobs_completed' => 40]);
        $cat2 = ServiceCategory::factory()->create(['parent_id' => null]);
        TradespersonService::factory()->create(['tradesperson_id' => $profile->id, 'category_id' => $cat2->id, 'title' => 'Premium', 'base_price' => 90000]);

        $this->getJson('/api/v1/services/listings?sort=price_asc')->assertJsonPath('data.0.title', 'Cheap');
        $this->getJson('/api/v1/services/listings?sort=price_desc')->assertJsonPath('data.0.title', 'Premium');
        $this->getJson('/api/v1/services/listings?sort=rating')->assertJsonPath('data.0.title', 'Premium');
        $this->getJson('/api/v1/services/listings?sort=popular&per_page=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Premium');
        $this->getJson('/api/v1/services/listings?sort=oops')->assertStatus(422);
    }
}
