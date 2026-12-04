<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Document;
use App\Models\Message;
use App\Models\TradespersonProfile;
use App\Models\User;
use App\Support\Uploads;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrivateFilesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake(config('bimyou.uploads_disk'));
        Storage::fake(config('bimyou.private_disk'));
    }

    public function test_documents_are_stored_privately_and_only_the_owner_can_download_them(): void
    {
        $owner = $this->approvedPro();
        $otherPro = $this->approvedPro();
        $client = $this->user(UserRole::Client);

        Sanctum::actingAs($owner);
        $response = $this->postJson('/api/v1/tradesperson/documents', [
            'type' => 'certificate',
            'file' => UploadedFile::fake()->create('certificate.pdf', 50, 'application/pdf'),
        ])->assertCreated();

        $document = Document::query()->firstOrFail();

        Storage::disk(config('bimyou.private_disk'))->assertExists($document->file_path);
        Storage::disk(config('bimyou.uploads_disk'))->assertMissing($document->file_path);

        $url = $response->json('data.file_url');
        $this->assertStringContainsString('/api/v1/documents/'.$document->id.'/file', (string) $url);

        $this->get($url)->assertOk();

        Sanctum::actingAs($otherPro);
        $this->getJson('/api/v1/documents/'.$document->id.'/file')->assertForbidden();

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/documents/'.$document->id.'/file')->assertForbidden();
    }

    public function test_unauthenticated_users_cannot_download_documents(): void
    {
        $document = Document::factory()->create();

        $this->getJson('/api/v1/documents/'.$document->id.'/file')->assertUnauthorized();
    }

    public function test_message_attachments_are_private_to_the_booking_parties(): void
    {
        $client = $this->user(UserRole::Client);
        $pro = $this->approvedPro();
        $stranger = $this->user(UserRole::Client);
        $booking = Booking::factory()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'status' => BookingStatus::Accepted,
        ]);

        Sanctum::actingAs($client);
        $response = $this->postJson('/api/v1/bookings/'.$booking->id.'/messages', [
            'attachment' => UploadedFile::fake()->image('leak.jpg'),
        ])->assertCreated();

        $message = Message::query()->firstOrFail();

        Storage::disk(config('bimyou.private_disk'))->assertExists($message->attachment_path);
        Storage::disk(config('bimyou.uploads_disk'))->assertMissing($message->attachment_path);

        $this->get($response->json('data.attachment_url'))->assertOk();

        Sanctum::actingAs($pro);
        $this->getJson('/api/v1/bookings/'.$booking->id.'/messages/'.$message->id.'/attachment')->assertOk();

        Sanctum::actingAs($stranger);
        $this->getJson('/api/v1/bookings/'.$booking->id.'/messages/'.$message->id.'/attachment')->assertForbidden();
    }

    public function test_staff_can_open_private_files_from_the_admin_panel_but_clients_cannot(): void
    {
        $pro = $this->approvedPro();
        Sanctum::actingAs($pro);
        $this->postJson('/api/v1/tradesperson/documents', [
            'type' => 'id_card',
            'file' => UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'),
        ])->assertCreated();

        $document = Document::query()->firstOrFail();

        $admin = $this->user(UserRole::Admin);
        $this->actingAs($admin)->get(route('admin.documents.file', $document))->assertOk();

        $this->actingAs($this->user(UserRole::Client))
            ->get(route('admin.documents.file', $document))
            ->assertForbidden();
    }

    private function user(UserRole $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->assignRole($role->value);

        return $user;
    }

    private function approvedPro(): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole(UserRole::Tradesperson->value);
        TradespersonProfile::factory()->approved()->for($user)->create();

        return $user;
    }

    public function test_unsafe_stored_paths_are_never_resolved(): void
    {
        foreach (['../.env', 'documents/../../.env', '/etc/passwd', 'file:///etc/passwd', 'a\\b', './x', ''] as $path) {
            $this->assertFalse(Uploads::isSafePath($path), $path);
        }

        foreach (['documents/abc.pdf', 'chat/2026/10/x.jpg'] as $path) {
            $this->assertTrue(Uploads::isSafePath($path), $path);
        }
    }
}
