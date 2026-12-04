<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Favorite;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Dashboard figures come from the database and follow the chosen period.
 */
class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
    }

    public function test_the_professional_figures_and_the_period_filter(): void
    {
        $pro = User::factory()->tradesperson()->create();
        $pro->assignRole('tradesperson');
        $profile = TradespersonProfile::factory()->for($pro)->create(['verification_status' => 'approved', 'rating_avg' => 4.5]);
        $category = ServiceCategory::factory()->create(['parent_id' => null]);
        TradespersonService::factory()->create(['tradesperson_id' => $profile->id, 'category_id' => $category->id]);
        $client = User::factory()->client()->create();

        $make = fn (string $status, $when) => Booking::factory()->create([
            'client_id' => $client->id, 'tradesperson_id' => $pro->id, 'category_id' => $category->id,
            'status' => $status, 'created_at' => $when,
        ]);

        $make('pending', now());
        $make('accepted', now());
        $done = $make('completed', now());
        $make('cancelled', now());
        $old = $make('completed', now()->subYear()->subMonths(2));

        Payment::factory()->captured()->create(['booking_id' => $done->id, 'amount' => 11000, 'platform_fee' => 1000, 'payout_amount' => 10000, 'paid_at' => now()]);
        Payment::factory()->captured()->create(['booking_id' => $old->id, 'amount' => 5500, 'platform_fee' => 500, 'payout_amount' => 5000, 'paid_at' => now()->subYear()->subMonths(2)]);
        Review::factory()->create(['tradesperson_id' => $pro->id, 'client_id' => $client->id, 'booking_id' => $done->id, 'rating' => 5, 'comment' => 'Parfait']);

        Sanctum::actingAs($pro);

        $this->getJson('/api/v1/tradesperson/stats?period=month')
            ->assertOk()
            ->assertJsonPath('data.period.key', 'month')
            ->assertJsonPath('data.revenue.total', 15000)
            ->assertJsonPath('data.revenue.today', 10000)
            ->assertJsonPath('data.revenue.month', 10000)
            ->assertJsonPath('data.revenue.year', 10000)
            ->assertJsonPath('data.revenue.period', 10000)
            ->assertJsonPath('data.bookings.total', 4)
            ->assertJsonPath('data.bookings.pending', 1)
            ->assertJsonPath('data.bookings.confirmed', 1)
            ->assertJsonPath('data.bookings.completed', 1)
            ->assertJsonPath('data.bookings.cancelled', 1)
            ->assertJsonPath('data.services_count', 1)
            ->assertJsonPath('data.categories_count', 1)
            ->assertJsonPath('data.clients_count', 1)
            ->assertJsonPath('data.reviews_count', 1)
            ->assertJsonPath('data.rating_avg', 4.5)
            ->assertJsonPath('data.latest_reviews.0.comment', 'Parfait')
            ->assertJsonCount(1, 'data.new_requests');

        // The chart has one point per day of the month, and the revenue adds up.
        $series = $this->getJson('/api/v1/tradesperson/stats?period=month')->json('data.series');
        $this->assertCount(now()->daysInMonth, $series['revenue']);
        $this->assertSame(10000, array_sum(array_column($series['revenue'], 'value')));
        $this->assertSame(4, array_sum(array_column($series['bookings'], 'value')));

        // Custom range: only the old booking and payment.
        $from = now()->subYear()->subMonths(3)->toDateString();
        $to = now()->subYear()->toDateString();
        $this->getJson("/api/v1/tradesperson/stats?period=custom&from={$from}&to={$to}")
            ->assertOk()
            ->assertJsonPath('data.bookings.total', 1)
            ->assertJsonPath('data.revenue.period', 5000)
            ->assertJsonPath('data.revenue.total', 15000);

        $this->getJson('/api/v1/tradesperson/stats?period=year')->assertOk()->assertJsonPath('data.period.bucket', 'month');
        $this->getJson('/api/v1/tradesperson/stats?period=today')->assertOk()->assertJsonPath('data.period.bucket', 'hour');
        $this->getJson('/api/v1/tradesperson/stats?period=custom')->assertStatus(422);
        $this->getJson('/api/v1/tradesperson/stats?period=custom&from=2024-01-01&to=2023-01-01')->assertStatus(422);
        $this->getJson('/api/v1/tradesperson/stats?period=forever')->assertStatus(422);
    }

    public function test_the_agent_figures(): void
    {
        $agent = User::factory()->agent()->create();
        $agent->assignRole('agent');
        $client = User::factory()->client()->create();

        $published = Property::factory()->create(['user_id' => $agent->id, 'status' => 'published', 'views_count' => 12]);
        Property::factory()->create(['user_id' => $agent->id, 'status' => 'published', 'views_count' => 8]);
        Property::factory()->create(['user_id' => $agent->id, 'status' => 'pending']);
        Property::factory()->create(['user_id' => $agent->id, 'status' => 'sold']);
        Property::factory()->count(2)->create(['user_id' => $agent->id, 'status' => 'rented']);
        Property::factory()->create(['user_id' => $agent->id, 'status' => 'archived']);
        Property::factory()->create(); // someone else's: never counted

        PropertyInquiry::factory()->create(['property_id' => $published->id, 'user_id' => $client->id, 'type' => 'visit', 'status' => 'new']);
        PropertyInquiry::factory()->create(['property_id' => $published->id, 'user_id' => $client->id, 'type' => 'message', 'status' => 'read']);
        PropertyInquiry::factory()->create(['property_id' => $published->id, 'user_id' => null, 'email' => 'guest@example.test', 'type' => 'visit', 'status' => 'accepted']);
        PropertyInquiry::factory()->create(['property_id' => $published->id, 'user_id' => null, 'email' => 'old@example.test', 'type' => 'message', 'created_at' => now()->subYears(2)]);
        Favorite::query()->create(['user_id' => $client->id, 'type' => 'property', 'target_id' => $published->id]);

        Sanctum::actingAs($agent);

        $this->getJson('/api/v1/agent/stats?period=year')
            ->assertOk()
            ->assertJsonPath('data.listings.total', 7)
            ->assertJsonPath('data.listings.active', 2)
            ->assertJsonPath('data.listings.pending', 1)
            ->assertJsonPath('data.listings.sold', 1)
            ->assertJsonPath('data.listings.rented', 2)
            ->assertJsonPath('data.listings.archived', 1)
            ->assertJsonPath('data.contact_requests', 3)
            ->assertJsonPath('data.interested_clients', 2)
            ->assertJsonPath('data.favorites_received', 1)
            ->assertJsonPath('data.visits.requested', 2)
            ->assertJsonPath('data.visits.pending', 1)
            ->assertJsonPath('data.visits.accepted', 1)
            ->assertJsonPath('data.views_total', (int) Property::query()->where('user_id', $agent->id)->sum('views_count'));

        // The old request only shows with a wide custom period.
        $from = now()->subYears(3)->toDateString();
        $this->getJson("/api/v1/agent/stats?period=custom&from={$from}&to=".now()->toDateString())
            ->assertOk()->assertJsonPath('data.contact_requests', 4);
    }

    public function test_each_space_only_sees_its_own_figures(): void
    {
        Sanctum::actingAs(User::factory()->client()->create());
        $this->getJson('/api/v1/agent/stats')->assertForbidden();
        $this->getJson('/api/v1/tradesperson/stats')->assertForbidden();

        Sanctum::actingAs(User::factory()->agent()->create());
        $this->getJson('/api/v1/tradesperson/stats')->assertForbidden();
    }
}
