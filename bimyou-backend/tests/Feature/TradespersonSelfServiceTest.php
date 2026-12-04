<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TradespersonSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_a_pro_can_view_and_update_their_own_profile(): void
    {
        $pro = $this->approvedPro();
        Sanctum::actingAs($pro);

        $this->getJson('/api/v1/tradesperson/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $pro->tradespersonProfile->id);

        $this->putJson('/api/v1/tradesperson/profile', [
            'bio' => 'Fifteen years fixing leaky taps.',
            'service_radius_km' => 25,
        ])
            ->assertOk()
            ->assertJsonPath('data.bio', 'Fifteen years fixing leaky taps.')
            ->assertJsonPath('data.service_radius_km', 25);
    }

    public function test_a_client_has_no_tradesperson_profile_to_manage(): void
    {
        $client = User::factory()->client()->create();
        $client->assignRole(UserRole::Client->value);
        $client->clientProfile()->create([]);

        Sanctum::actingAs($client);

        $this->getJson('/api/v1/tradesperson/profile')->assertNotFound();
    }

    public function test_uploading_a_document_resets_verification_to_pending(): void
    {
        Storage::fake(config('bimyou.uploads_disk'));
        Storage::fake(config('bimyou.private_disk'));

        $pro = $this->approvedPro();
        Sanctum::actingAs($pro);

        $this->postJson('/api/v1/tradesperson/documents', [
            'type' => 'certificate',
            'file' => UploadedFile::fake()->create('certificate.pdf', 200, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'certificate')
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(
            VerificationStatus::Pending,
            $pro->tradespersonProfile->fresh()->verification_status,
        );
    }

    public function test_a_pro_can_crud_their_own_services_and_cannot_duplicate_a_category(): void
    {
        $pro = $this->approvedPro();
        $categoryA = ServiceCategory::factory()->create();
        $categoryB = ServiceCategory::factory()->create();

        Sanctum::actingAs($pro);

        $create = $this->postJson('/api/v1/tradesperson/services', [
            'category_id' => $categoryA->id,
            'price_type' => 'fixed',
            'base_price' => 5000,
        ])->assertCreated();

        $serviceId = $create->json('data.id');

        // Duplicate category is rejected.
        $this->postJson('/api/v1/tradesperson/services', [
            'category_id' => $categoryA->id,
            'price_type' => 'fixed',
            'base_price' => 3000,
        ])->assertUnprocessable();

        $this->putJson('/api/v1/tradesperson/services/'.$serviceId, [
            'category_id' => $categoryB->id,
            'base_price' => 6000,
        ])
            ->assertOk()
            ->assertJsonPath('data.category_id', $categoryB->id)
            ->assertJsonPath('data.base_price', 6000);

        $this->putJson('/api/v1/tradesperson/services/'.$serviceId.'/status')
            ->assertOk()
            ->assertJsonPath('data.id', (int) $serviceId);

        $this->assertDatabaseHas('tradesperson_services', [
            'id' => $serviceId,
            'is_active' => false,
        ]);

        $this->deleteJson('/api/v1/tradesperson/services/'.$serviceId)
            ->assertNoContent();

        $this->assertDatabaseMissing('tradesperson_services', ['id' => $serviceId]);
    }

    public function test_a_pro_cannot_modify_another_pros_service(): void
    {
        $pro = $this->approvedPro();
        $otherPro = $this->approvedPro();
        $category = ServiceCategory::factory()->create();

        $otherService = $otherPro->tradespersonProfile->services()->create([
            'category_id' => $category->id,
            'price_type' => 'fixed',
            'base_price' => 4000,
        ]);

        Sanctum::actingAs($pro);

        $this->putJson('/api/v1/tradesperson/services/'.$otherService->id, ['base_price' => 1])
            ->assertForbidden();

        $this->deleteJson('/api/v1/tradesperson/services/'.$otherService->id)
            ->assertForbidden();
    }

    public function test_inactive_services_are_excluded_from_public_search(): void
    {
        $pro = $this->approvedPro();
        $category = ServiceCategory::factory()->create();

        $service = $pro->tradespersonProfile->services()->create([
            'category_id' => $category->id,
            'price_type' => 'fixed',
            'base_price' => 4000,
        ]);

        $this->getJson('/api/v1/services/tradespeople?category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        Sanctum::actingAs($pro);
        $this->putJson('/api/v1/tradesperson/services/'.$service->id.'/status')->assertOk();

        $this->getJson('/api/v1/services/tradespeople?category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    private function approvedPro(): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole(UserRole::Tradesperson->value);
        TradespersonProfile::factory()->approved()->for($user)->create([
            'lat' => 48.8566,
            'lng' => 2.3522,
            'service_radius_km' => 20,
        ]);

        return $user;
    }
}
