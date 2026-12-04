<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\TradespersonProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Messenger-style chat between two people.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $pro;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        $this->client = User::factory()->client()->create(['name' => 'Sara Client']);
        $this->pro = User::factory()->tradesperson()->create(['name' => 'Karim Plombier']);
        TradespersonProfile::factory()->for($this->pro)->create(['verification_status' => 'approved']);
        $this->agent = User::factory()->agent()->create(['name' => 'Nadia Immo']);
        AgentProfile::create(['user_id' => $this->agent->id, 'agency_name' => 'Anfa Immo', 'city' => 'Casablanca', 'verification_status' => 'approved']);
    }

    private function open(User $from, User $to): int
    {
        Sanctum::actingAs($from);

        return $this->postJson('/api/v1/chat/conversations', ['user_id' => $to->id])->json('data.id');
    }

    public function test_a_client_can_write_to_a_pro_and_an_agent_and_the_pair_is_unique(): void
    {
        Sanctum::actingAs($this->client);

        $first = $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->pro->id])
            ->assertCreated()
            ->assertJsonPath('data.person.name', 'Karim Plombier')
            ->assertJsonPath('data.person.kind', 'professional');

        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->pro->id])
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->agent->id])
            ->assertCreated()
            ->assertJsonPath('data.person.kind', 'agent')
            ->assertJsonPath('data.person.subtitle', 'Anfa Immo');

        $this->assertDatabaseCount('conversations', 2);

        // The other direction reuses the same conversation (the pro may answer).
        Sanctum::actingAs($this->pro);
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->client->id])
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));
    }

    public function test_strangers_cannot_write_to_a_client_but_a_booking_unlocks_it(): void
    {
        $stranger = User::factory()->client()->create();
        Sanctum::actingAs($stranger);
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->client->id])->assertForbidden();
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $stranger->id])->assertForbidden();

        Booking::factory()->create(['client_id' => $this->client->id, 'tradesperson_id' => $this->pro->id]);

        Sanctum::actingAs($this->pro);
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->client->id])->assertCreated();
    }

    public function test_a_visit_request_lets_the_agent_write_to_the_client(): void
    {
        $property = Property::factory()->create(['user_id' => $this->agent->id]);
        PropertyInquiry::factory()->create(['property_id' => $property->id, 'user_id' => $this->client->id]);

        Sanctum::actingAs($this->agent);
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $this->client->id])->assertCreated();
    }

    public function test_messages_unread_counters_read_receipts_and_polling(): void
    {
        $id = $this->open($this->client, $this->pro);

        Sanctum::actingAs($this->client);
        $m1 = $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'Bonjour 👋'])
            ->assertCreated()
            ->assertJsonPath('data.is_mine', true)
            ->assertJsonPath('data.body', 'Bonjour 👋')
            ->json('data.id');
        $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'Disponible demain ?'])->assertCreated();

        // Nothing in the inbox of the sender as unread, two for the pro.
        $this->getJson('/api/v1/chat/unread-count')->assertJsonPath('data.unread_count', 0);

        Sanctum::actingAs($this->pro);
        $this->getJson('/api/v1/chat/unread-count')->assertJsonPath('data.unread_count', 2);
        $this->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 2)
            ->assertJsonPath('data.0.last_message.body', 'Disponible demain ?')
            ->assertJsonPath('data.0.person.name', 'Sara Client');

        // Two quick messages produce a single notification (no push spam).
        $this->assertSame(1, Notification::query()->where('user_id', $this->pro->id)->where('type', 'chat.message')->count());

        // Polling: only what is newer than the last known id.
        $this->getJson("/api/v1/chat/conversations/{$id}/messages?after={$m1}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Disponible demain ?')
            ->assertJsonPath('data.0.is_mine', false);

        $this->postJson("/api/v1/chat/conversations/{$id}/read")->assertOk()->assertJsonPath('data.marked', 2);
        $this->getJson('/api/v1/chat/unread-count')->assertJsonPath('data.unread_count', 0);
        $this->assertNotNull(Notification::query()->where('user_id', $this->pro->id)->where('type', 'chat.message')->first()->read_at);

        // The client sees the "seen" mark.
        Sanctum::actingAs($this->client);
        $this->getJson("/api/v1/chat/conversations/{$id}/messages")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.other_last_read_id', $m1 + 1);
    }

    public function test_only_the_two_participants_can_read_or_write(): void
    {
        $id = $this->open($this->client, $this->pro);
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'secret'])->assertCreated();

        Sanctum::actingAs($this->agent);
        $this->getJson("/api/v1/chat/conversations/{$id}/messages")->assertNotFound();
        $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'intrus'])->assertNotFound();
        $this->postJson("/api/v1/chat/conversations/{$id}/read")->assertNotFound();
        $this->getJson('/api/v1/chat/conversations')->assertJsonCount(0, 'data');
    }

    public function test_search_in_the_inbox_and_search_for_people(): void
    {
        $a = $this->open($this->client, $this->pro);
        $b = $this->open($this->client, $this->agent);
        foreach ([$a, $b] as $id) {
            $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'Salut'])->assertCreated();
        }

        $this->getJson('/api/v1/chat/conversations?q=Karim')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.person.name', 'Karim Plombier');

        $this->getJson('/api/v1/chat/people?q=Nad')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->agent->id);

        // A plain client is not discoverable by strangers…
        Sanctum::actingAs(User::factory()->client()->create());
        $this->getJson('/api/v1/chat/people?q=Sara')->assertJsonCount(0, 'data');
        // …and a pending professional neither.
        $pending = User::factory()->tradesperson()->create(['name' => 'Pending Pro']);
        TradespersonProfile::factory()->for($pending)->create(['verification_status' => 'pending']);
        $this->getJson('/api/v1/chat/people?q=Pending')->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/chat/conversations', ['user_id' => $pending->id])->assertForbidden();
    }

    public function test_attachments_are_private_to_the_conversation(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $id = $this->open($this->client, $this->pro);
        $response = $this->postJson("/api/v1/chat/conversations/{$id}/messages", [
            'attachment' => UploadedFile::fake()->image('plan.jpg'),
        ])->assertCreated();

        $url = $response->json('data.attachment_url');
        $this->assertNotNull($url);
        $this->get($url)->assertOk();

        Sanctum::actingAs($this->agent);
        $this->get($url)->assertNotFound();
    }

    public function test_an_empty_message_is_rejected(): void
    {
        $id = $this->open($this->client, $this->pro);
        $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => ''])->assertUnprocessable();
    }

    public function test_a_suspended_person_cannot_be_contacted(): void
    {
        $id = $this->open($this->client, $this->pro);
        $this->pro->update(['status' => 'suspended']);

        $this->postJson("/api/v1/chat/conversations/{$id}/messages", ['body' => 'Allo'])->assertForbidden();
    }
}
