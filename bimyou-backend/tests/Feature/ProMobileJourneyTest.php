<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The whole professional journey of the mobile app, exactly as the app sends
 * it: three sign-up steps (no phone, no document), straight into the
 * dashboard, then a priced service with a photo that clients can see.
 */
class ProMobileJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.verification.required' => false]);
        Storage::fake(config('bimyou.uploads_disk'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $categoryId): array
    {
        return [
            'name' => 'Youssef Alami',
            'address' => '12 rue des Orangers',
            'city' => 'Marrakech',
            'category_id' => $categoryId,
            'years_experience' => 6,
            'email' => 'youssef@example.test',
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ];
    }

    public function test_the_three_steps_create_an_approved_account_with_its_trade(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);

        $response = $this->postJson('/api/v1/auth/register/tradesperson', $this->payload($category->id))
            ->assertCreated()
            ->assertJsonPath('data.role', 'tradesperson')
            ->assertJsonPath('data.tradesperson_profile.verification_status', 'approved')
            ->assertJsonPath('data.tradesperson_profile.city', 'Marrakech')
            ->assertJsonPath('data.tradesperson_profile.years_experience', 6);
        $this->assertNotEmpty($response->json('token'));

        $user = User::query()->where('email', 'youssef@example.test')->firstOrFail();
        $this->assertNull($user->phone);
        $this->assertSame($category->id, $user->tradespersonProfile->services()->firstOrFail()->category_id);
        $this->assertSame(0, $user->tradespersonProfile->documents()->count());
    }

    public function test_the_registration_list_of_trades_is_the_one_of_the_website(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $parent = ServiceCategory::factory()->create(['name' => 'Electricians', 'slug' => 'electricians', 'parent_id' => null]);
        ServiceCategory::factory()->create(['name' => 'Wiring', 'slug' => 'wiring', 'parent_id' => $parent->id]);

        $names = collect($this->getJson('/api/v1/services/categories')->assertOk()->json('data'))->pluck('name')->all();

        // Same query as the website sign-up page: top-level trades by name.
        $this->assertSame(['Electricians', 'Plumbers'], $names);
    }

    public function test_the_app_steps_are_validated(): void
    {
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        foreach (['name', 'address', 'city', 'category_id', 'years_experience', 'email', 'password'] as $field) {
            $data = $this->payload($category->id);
            unset($data[$field]);
            $this->postJson('/api/v1/auth/register/tradesperson', $data)->assertStatus(422)->assertJsonValidationErrors($field);
        }

        $data = $this->payload($category->id);
        $data['password_confirmation'] = 'different12';
        $this->postJson('/api/v1/auth/register/tradesperson', $data)->assertStatus(422)->assertJsonValidationErrors('password_confirmation');
    }

    public function test_sign_in_then_dashboard_then_a_priced_service_clients_can_see(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $this->postJson('/api/v1/auth/register/tradesperson', $this->payload($category->id))->assertCreated();

        $login = $this->postJson('/api/v1/auth/login', ['email' => 'youssef@example.test', 'password' => 'password12'])->assertOk();
        $token = (string) $login->json('token');
        $headers = ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];

        $this->getJson('/api/v1/auth/me', $headers)->assertOk()->assertJsonPath('data.tradesperson_profile.verification_status', 'approved');
        $this->getJson('/api/v1/tradesperson/dashboard', $headers)->assertOk()->assertJsonStructure(['data' => ['active', 'requests', 'earnings', 'profile_steps']]);

        // The sign-up already created one service for the chosen trade; the
        // pro edits it with a title, a price and a photo.
        $service = $this->getJson('/api/v1/tradesperson/services', $headers)->assertOk()->json('data.0');
        $this->post('/api/v1/tradesperson/services/'.$service['id'], [
            '_method' => 'PUT',
            'title' => 'Leak repair',
            'price_type' => 'fixed',
            'base_price' => 15000,
            'city' => 'Marrakech',
            'cover' => UploadedFile::fake()->image('leak.jpg', 800, 500),
        ], $headers)->assertOk()->assertJsonPath('data.title', 'Leak repair')->assertJsonPath('data.base_price', 15000);

        // A second service in another trade, created from scratch.
        $second = ServiceCategory::factory()->create(['name' => 'Painters', 'slug' => 'painters', 'parent_id' => null]);
        $this->post('/api/v1/tradesperson/services', [
            'category_id' => $second->id,
            'title' => 'Interior painting',
            'price_type' => 'hourly',
            'base_price' => 8000,
            'city' => 'Marrakech',
        ], $headers)->assertCreated();

        $listing = $this->getJson('/api/v1/services/listings')->assertOk()->assertJsonCount(2, 'data');
        $titles = collect($listing->json('data'))->pluck('title')->sort()->values()->all();
        $this->assertSame(['Interior painting', 'Leak repair'], $titles);
    }
}
