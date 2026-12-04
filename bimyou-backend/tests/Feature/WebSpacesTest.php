<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\AgentReview;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Website: the three account types, the agent space, switching spaces,
 * the messages page and the professional's statistics / commission.
 */
class WebSpacesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
        config(['bimyou.verification.required' => false]);
        Storage::fake('public');
    }

    private function agent(): User
    {
        $agent = User::factory()->agent()->create(['name' => 'Nadia Immo']);
        $agent->assignRole('agent');
        AgentProfile::create(['user_id' => $agent->id, 'agency_name' => 'Anfa Immo', 'city' => 'Casablanca', 'verification_status' => 'approved']);

        return $agent;
    }

    public function test_the_registration_page_offers_the_three_account_types(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('register.client'), false)
            ->assertSee(route('register.tradesperson'), false)
            ->assertSee(route('register.agent'), false)
            ->assertSee('I am a real estate agent');

        $this->get(route('register.agent'))->assertOk()->assertSee('Join as a real estate agent');
    }

    public function test_an_agent_signs_up_on_the_website_and_lands_in_the_agent_space(): void
    {
        $this->post(route('register.agent'), [
            'name' => 'Salma Agent',
            'agency_name' => 'Atlas Immo',
            'email' => 'salma@example.com',
            'address' => '12 rue Moulay Youssef',
            'city' => 'Casablanca',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'salma@example.com')->firstOrFail();
        $this->assertSame('agent', $user->role->value);
        $this->assertSame('Atlas Immo', $user->agentProfile->agency_name);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Agent dashboard')
            ->assertSee('Add a property')
            ->assertSee('Requests and visits');
    }

    public function test_the_agent_dashboard_stats_follow_the_period_filter(): void
    {
        $agent = $this->agent();
        $property = Property::factory()->create(['user_id' => $agent->id, 'status' => 'published']);
        $client = User::factory()->client()->create();
        PropertyInquiry::factory()->create(['property_id' => $property->id, 'user_id' => $client->id, 'type' => 'visit']);

        $this->actingAs($agent)->get(route('dashboard'))
            ->assertOk()->assertSee('Contact requests')->assertSee('Visit requests')->assertSee('This month');

        foreach (['today', 'month', 'year'] as $period) {
            $this->actingAs($agent)->get(route('dashboard', ['period' => $period]))->assertOk();
        }

        $this->actingAs($agent)->get(route('dashboard', ['period' => 'custom', 'from' => now()->subDays(10)->toDateString(), 'to' => now()->toDateString()]))->assertOk();
        // A reversed range is refused instead of showing wrong figures.
        $this->actingAs($agent)->from(route('dashboard'))->get(route('dashboard', ['period' => 'custom', 'from' => '2026-05-10', 'to' => '2026-05-01']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_the_agent_answers_a_visit_request_from_the_website(): void
    {
        $agent = $this->agent();
        $property = Property::factory()->create(['user_id' => $agent->id]);
        $client = User::factory()->client()->create();
        $inquiry = PropertyInquiry::factory()->create(['property_id' => $property->id, 'user_id' => $client->id, 'type' => 'visit', 'status' => 'new']);

        $this->actingAs($agent)->get(route('provider.properties.inquiries'))
            ->assertOk()->assertSee('Accept the visit')->assertSee(route('dash.chat.start', $client->id), false);

        $this->actingAs($agent)->post(route('provider.properties.inquiries.respond', $inquiry), [
            'status' => 'accepted',
            'note' => 'Devant la villa',
            'scheduled_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $this->assertSame('accepted', $inquiry->fresh()->status->value);
        $this->assertDatabaseHas('notifications', ['user_id' => $client->id, 'type' => 'property.visit_accepted']);

        // Somebody else's request cannot be answered.
        $other = $this->agent2();
        $this->actingAs($other)->post(route('provider.properties.inquiries.respond', $inquiry), ['status' => 'declined'])->assertForbidden();
    }

    private function agent2(): User
    {
        $a = User::factory()->agent()->create();
        $a->assignRole('agent');
        AgentProfile::create(['user_id' => $a->id, 'verification_status' => 'approved']);

        return $a;
    }

    public function test_the_agent_profile_and_reviews_pages(): void
    {
        $agent = $this->agent();

        $this->actingAs($agent)->put(route('dash.agent.profile.update'), [
            'agency_name' => 'Nouvelle Agence', 'whatsapp' => '+212600000000', 'city' => 'Rabat', 'years_experience' => 7, 'bio' => 'Spécialiste villas.',
        ])->assertRedirect(route('dash.agent.profile'));

        $this->assertSame('Nouvelle Agence', $agent->agentProfile->fresh()->agency_name);
        $this->actingAs($agent)->get(route('dash.agent.profile'))->assertOk()->assertSee('Nouvelle Agence');

        $client = User::factory()->client()->create(['name' => 'Sara Client']);
        AgentReview::create(['agent_id' => $agent->id, 'client_id' => $client->id, 'rating' => 5, 'comment' => 'Excellent suivi']);
        $this->actingAs($agent)->get(route('dash.agent.reviews'))->assertOk()->assertSee('Excellent suivi');

        // A client cannot open the agent pages.
        $this->actingAs($client)->get(route('dash.agent.profile'))->assertForbidden();
    }

    public function test_one_account_switches_and_adds_spaces_without_a_second_account(): void
    {
        $client = User::factory()->client()->create(['name' => 'Sara Client']);
        $client->assignRole('client');
        $client->clientProfile()->create([]);

        $this->actingAs($client)->get(route('account.spaces'))->assertOk()->assertSee('Real estate agent space');

        // Cannot switch to a space that does not exist yet.
        $this->actingAs($client)->post(route('account.spaces.switch'), ['role' => 'agent'])->assertSessionHasErrors('role');

        $this->actingAs($client)->post(route('account.spaces.enable', 'agent'), [
            'agency_name' => 'Sara Immo', 'address' => '1 rue X', 'city' => 'Rabat',
        ])->assertRedirect(route('dashboard'));

        $client->refresh();
        $this->assertSame('agent', $client->role->value);
        $this->assertSame(1, User::query()->where('name', 'Sara Client')->count());

        $this->get(route('dashboard'))->assertOk()->assertSee('Agent dashboard');

        // Back to the client space, still the same account.
        $this->post(route('account.spaces.switch'), ['role' => 'client'])->assertRedirect(route('dashboard'));
        $this->assertSame('client', $client->fresh()->role->value);

        // Adding the same space twice is refused.
        $this->post(route('account.spaces.enable', 'agent'), ['address' => 'x', 'city' => 'y'])->assertSessionHasErrors('role');
        $this->post(route('account.spaces.enable', 'admin'))->assertNotFound();
    }

    public function test_the_messages_page_and_its_json_endpoints_work_with_the_website_session(): void
    {
        $agent = $this->agent();
        $client = User::factory()->client()->create(['name' => 'Sara Client']);

        $this->actingAs($client)->get(route('dash.chat.start', $agent->id))->assertRedirect();
        $conversationId = \App\Models\Conversation::query()->value('id');
        $this->assertNotNull($conversationId);

        $this->actingAs($client)->get(route('dash.chat', ['c' => $conversationId]))->assertOk()->assertSee('Messages');

        $send = $this->actingAs($client)->postJson("/dashboard/chat/conversations/{$conversationId}/messages", ['body' => 'Bonjour'])
            ->assertCreated()->assertJsonPath('data.body', 'Bonjour');

        $this->actingAs($agent)->getJson('/dashboard/chat/conversations')
            ->assertOk()->assertJsonPath('data.0.unread_count', 1)->assertJsonPath('data.0.person.name', 'Sara Client');
        $this->assertNotNull($send->json('data.id'));

        // The attachment link points at the website route, not the mobile API.
        $withFile = $this->actingAs($client)->post("/dashboard/chat/conversations/{$conversationId}/messages", [
            'attachment' => UploadedFile::fake()->image('plan.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertStringContainsString('/dashboard/chat/', $withFile->json('data.attachment_url'));
        $this->actingAs($agent)->get($withFile->json('data.attachment_url'))->assertOk();

        // Strangers cannot start a conversation with a client.
        $stranger = User::factory()->client()->create();
        $this->actingAs($stranger)->get(route('dash.chat.start', $client->id))->assertForbidden();
    }

    public function test_the_professional_sees_revenue_filters_and_the_commission_preview(): void
    {
        $pro = User::factory()->tradesperson()->create(['name' => 'Youssef Alami']);
        $profile = TradespersonProfile::factory()->approved()->create(['user_id' => $pro->id]);
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($pro)->get(route('dashboard'))->assertOk()->assertSee('Total revenue')->assertSee('This year')->assertSee('Revenue');

        $this->actingAs($pro)->get(route('dash.my-services'))
            ->assertOk()->assertSee('platform commission')->assertSee('data-pct="10', false)->assertSee('WhatsApp number');

        $this->actingAs($pro)->post(route('dash.my-services.store'), [
            'category_id' => $category->id,
            'title' => 'Fuite',
            'price_type' => 'fixed',
            'price' => '100',
            'phone' => '+212611111111',
            'whatsapp' => '+212622222222',
            'availability' => 'Lun-Sam',
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect(route('dash.my-services'));

        $service = TradespersonService::query()->where('tradesperson_id', $profile->id)->firstOrFail();
        $this->assertSame(10000, (int) $service->base_price);
        $this->assertSame('+212622222222', $service->whatsapp);
        $this->assertSame(2, $service->images()->count());

        // The public price is what the client pays: 100 + 10 % = 110 (never applied twice).
        $this->get(route('professionals.show', $pro->id))->assertOk()->assertSee('110');

        // Removing a photo from the edit form.
        $first = $service->images()->first();
        $this->actingAs($pro)->put(route('dash.my-services.update', $service), [
            'category_id' => $category->id, 'price_type' => 'fixed', 'price' => '100', 'remove_image_ids' => [$first->id],
        ])->assertRedirect();
        $this->assertSame(1, $service->images()->count());
    }

    public function test_public_pages_offer_a_message_button_to_signed_in_visitors(): void
    {
        $agent = $this->agent();
        $property = Property::factory()->create(['user_id' => $agent->id, 'status' => 'published', 'published_at' => now()]);
        $client = User::factory()->client()->create();

        $this->get(route('properties.show', $property->slug))->assertOk()->assertSee('Sign in to send a message')->assertSee('Anfa Immo');

        $this->actingAs($client)->get(route('properties.show', $property->slug))
            ->assertOk()->assertSee(route('dash.chat.start', $agent->id), false);

        $pro = User::factory()->tradesperson()->create();
        TradespersonProfile::factory()->approved()->create(['user_id' => $pro->id]);
        $this->actingAs($client)->get(route('professionals.show', $pro->id))
            ->assertOk()->assertSee(route('dash.chat.start', $pro->id), false);
    }
}
