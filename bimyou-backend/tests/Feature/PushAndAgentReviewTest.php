<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\PushServiceInterface;
use App\Jobs\SendPushNotificationJob;
use App\Models\AgentProfile;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\TradespersonProfile;
use App\Models\User;
use App\Services\FcmPushService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Push notifications (device tokens, ON/OFF, FCM driver) and agent reviews.
 */
class PushAndAgentReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
    }

    public function test_device_registration_and_the_push_switch(): void
    {
        $user = User::factory()->client()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications/preferences')->assertJsonPath('data.push_enabled', true);

        $token = str_repeat('a', 40);
        $this->postJson('/api/v1/devices', ['token' => $token, 'platform' => 'android'])
            ->assertCreated()->assertJsonPath('data.devices', 1);
        // Registering twice does not duplicate.
        $this->postJson('/api/v1/devices', ['token' => $token])->assertJsonPath('data.devices', 1);

        $this->putJson('/api/v1/notifications/preferences', ['push_enabled' => false])
            ->assertOk()->assertJsonPath('data.push_enabled', false);
        $this->assertFalse($user->fresh()->push_enabled);

        $this->deleteJson('/api/v1/devices', ['token' => $token])->assertJsonPath('data.devices', 0);
    }

    public function test_a_phone_passed_to_another_account_follows_the_new_owner(): void
    {
        $token = str_repeat('b', 40);
        $a = User::factory()->client()->create();
        $b = User::factory()->client()->create();

        Sanctum::actingAs($a);
        $this->postJson('/api/v1/devices', ['token' => $token])->assertCreated();
        Sanctum::actingAs($b);
        $this->postJson('/api/v1/devices', ['token' => $token])->assertCreated();

        $this->assertSame($b->id, DeviceToken::query()->where('token', $token)->value('user_id'));
    }

    public function test_push_is_skipped_when_the_user_switched_it_off(): void
    {
        $user = User::factory()->client()->create(['push_enabled' => false]);
        $notification = Notification::query()->create(['user_id' => $user->id, 'type' => 'x', 'payload' => ['title' => 'T']]);

        $spy = new class implements PushServiceInterface
        {
            public int $calls = 0;

            public function send(User $user, string $type, array $payload): void
            {
                $this->calls++;
            }
        };

        (new SendPushNotificationJob($notification->id))->handle($spy);
        $this->assertSame(0, $spy->calls);

        $user->update(['push_enabled' => true]);
        (new SendPushNotificationJob($notification->id))->handle($spy);
        $this->assertSame(1, $spy->calls);
    }

    public function test_the_fcm_driver_calls_google_and_drops_dead_tokens(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $file = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($file, json_encode(['project_id' => 'bimyon-test', 'client_email' => 'svc@bimyon-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['bimyou.push.driver' => 'fcm', 'bimyou.push.fcm_credentials' => $file]);
        Cache::forget('push.fcm.access_token');

        $user = User::factory()->client()->create();
        DeviceToken::query()->create(['user_id' => $user->id, 'token' => str_repeat('g', 40)]);
        DeviceToken::query()->create(['user_id' => $user->id, 'token' => str_repeat('d', 40)]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test'], 200),
            'fcm.googleapis.com/*' => Http::sequence()
                ->push(['name' => 'projects/bimyon-test/messages/1'], 200)
                ->push(['error' => ['status' => 'NOT_FOUND']], 404),
        ]);

        $this->assertInstanceOf(FcmPushService::class, app(PushServiceInterface::class));

        app(PushServiceInterface::class)->send($user, 'chat.message', ['title' => 'Sara', 'message' => 'Salut', 'conversation_id' => 12]);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'projects/bimyon-test/messages:send')
            && $r['message']['notification']['title'] === 'Sara'
            && $r['message']['data']['conversation_id'] === '12'
            && $r['message']['data']['type'] === 'chat.message');
        $this->assertSame(1, $user->deviceTokens()->count());

        @unlink($file);
    }

    private function approvedAgent(): User
    {
        $agent = User::factory()->agent()->create();
        AgentProfile::create(['user_id' => $agent->id, 'agency_name' => 'Anfa', 'verification_status' => 'approved']);

        return $agent;
    }

    public function test_only_a_client_with_an_accepted_visit_can_review_an_agent(): void
    {
        $agent = $this->approvedAgent();
        $property = Property::factory()->create(['user_id' => $agent->id]);
        $client = User::factory()->client()->create();
        $other = User::factory()->client()->create();

        $inquiry = PropertyInquiry::factory()->create(['property_id' => $property->id, 'user_id' => $client->id, 'status' => 'accepted']);
        PropertyInquiry::factory()->create(['property_id' => $property->id, 'user_id' => $other->id, 'status' => 'new']);

        // Visit not accepted → refused.
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 5])->assertForbidden();

        Sanctum::actingAs($client);
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 0])->assertUnprocessable();
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 4, 'comment' => 'Très pro'])
            ->assertCreated()
            ->assertJsonPath('data.verified', true);
        // One review per client.
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 5])->assertUnprocessable();

        // A second reviewer moves the average.
        $inquiry2 = PropertyInquiry::query()->where('user_id', $other->id)->first();
        $inquiry2->update(['status' => 'accepted']);
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 5])->assertCreated();

        $this->getJson("/api/v1/agents/{$agent->id}/reviews")
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.rating_avg', 4.5);

        // The agent sees the count in the dashboard stats.
        Sanctum::actingAs($agent);
        $this->getJson('/api/v1/agent/stats')->assertJsonPath('data.reviews_count', 2);

        // An agent cannot review himself.
        $this->postJson("/api/v1/agents/{$agent->id}/reviews", ['rating' => 5])->assertForbidden();
        $this->assertNotNull($inquiry);
    }

    public function test_a_professional_browsing_as_a_client_stays_visible_and_bookable(): void
    {
        $pro = User::factory()->tradesperson()->create();
        TradespersonProfile::factory()->for($pro)->create(['verification_status' => 'approved']);
        // Same account switched to the client space.
        $pro->update(['role' => 'client']);

        $this->getJson("/api/v1/tradespeople/{$pro->id}")->assertOk();
    }
}
