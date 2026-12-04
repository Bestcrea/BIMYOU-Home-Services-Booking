<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\ClientProfile;
use App\Models\Document;
use App\Models\Notification;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_a_user_can_change_their_password_with_the_correct_current_password(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/account/password', [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_changing_the_password_requires_the_correct_current_password(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/account/password', [
            'current_password' => 'wrong-password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    public function test_changing_the_password_revokes_other_tokens_but_keeps_the_current_one(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');

        $otherToken = $user->createToken('other-device')->plainTextToken;
        $currentToken = $user->createToken('this-device')->plainTextToken;

        $this->withToken($currentToken)
            ->putJson('/api/v1/account/password', [
                'current_password' => 'password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])->assertOk();

        $this->assertSame(1, $user->fresh()->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($currentToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }

    public function test_a_user_can_delete_their_account_which_anonymises_it_and_revokes_tokens(): void
    {
        $user = User::factory()->client()->create(['email' => 'leaving@example.test']);
        $user->assignRole('client');
        $token = $user->createToken('device')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/v1/account', ['password' => 'password'])
            ->assertOk();

        $fresh = $user->fresh();
        $this->assertNull($fresh->email);
        $this->assertSame('Deleted user', $fresh->name);
        $this->assertSame(0, $fresh->tokens()->count());

        $this->postJson('/api/v1/auth/login', ['email' => 'leaving@example.test', 'password' => 'password'])
            ->assertUnprocessable();
    }

    public function test_account_deletion_needs_the_correct_password(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/account', ['password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertNotNull($user->fresh()->email);
    }

    public function test_account_deletion_is_blocked_while_bookings_are_open(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');
        Booking::factory()->create(['client_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/account', ['password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('account');
    }

    public function test_a_suspended_user_loses_api_access_with_existing_tokens(): void
    {
        $user = User::factory()->client()->create();
        $user->assignRole('client');
        $token = $user->createToken('device')->plainTextToken;

        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->withToken($token)->getJson('/api/v1/client/profile')->assertForbidden();
        $this->assertSame(0, $user->fresh()->tokens()->count());
    }

    public function test_deleting_a_client_account_removes_personal_data_and_inbox(): void
    {
        $user = User::factory()->client()->create(['email' => 'gone@example.test', 'phone' => '+33600000001']);
        $user->assignRole('client');
        ClientProfile::factory()->create(['user_id' => $user->id]);
        Notification::factory()->create(['user_id' => $user->id]);
        DB::table('password_reset_tokens')->insert([
            'email' => 'gone@example.test',
            'token' => 'hashed',
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);
        $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertOk();

        $profile = ClientProfile::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNull($profile->default_address);
        $this->assertNull($profile->default_lat);
        $this->assertNull($profile->default_lng);
        $this->assertSame(0, Notification::query()->where('user_id', $user->id)->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'gone@example.test')->count());
        $this->assertNull($user->fresh()->phone);
    }

    public function test_deleting_a_tradesperson_account_removes_documents_payout_details_and_listings(): void
    {
        Storage::fake(config('bimyou.uploads_disk'));
        Storage::fake(config('bimyou.private_disk'));

        $user = User::factory()->tradesperson()->create(['avatar_path' => 'avatars/a.jpg']);
        $user->assignRole('tradesperson');
        $profile = TradespersonProfile::factory()->approved()->create(['user_id' => $user->id]);
        $service = TradespersonService::factory()->create(['tradesperson_id' => $profile->id]);
        $document = Document::factory()->create(['tradesperson_id' => $profile->id, 'file_path' => 'documents/id.pdf']);

        Storage::disk(config('bimyou.private_disk'))->put('documents/id.pdf', 'secret');
        Storage::disk(config('bimyou.private_disk'))->put('avatars/a.jpg', 'img');

        Sanctum::actingAs($user);
        $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertOk();

        $profile->refresh();
        $this->assertNull($profile->bio);
        $this->assertNull($profile->lat);
        $this->assertNull($profile->lng);
        $this->assertNull($profile->payout_details_json);
        $this->assertSame(VerificationStatus::Rejected, $profile->verification_status);
        $this->assertFalse($service->fresh()->is_active);
        $this->assertNull(Document::query()->find($document->id));
        Storage::disk(config('bimyou.private_disk'))->assertMissing('documents/id.pdf');
        Storage::disk(config('bimyou.private_disk'))->assertMissing('avatars/a.jpg');
    }

    public function test_staff_accounts_cannot_be_deleted_through_the_api(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertForbidden();
        $this->assertNotNull($admin->fresh()->email);
    }
}
