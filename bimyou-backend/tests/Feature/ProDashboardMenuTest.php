<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\TradespersonProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class ProDashboardMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    private function pro(): User
    {
        $user = User::factory()->tradesperson()->create();
        TradespersonProfile::factory()->approved()->create(['user_id' => $user->id]);

        return $user;
    }

    public function test_the_pro_menu_is_grouped_into_missions_showcase_real_estate_and_account(): void
    {
        $html = (string) $this->actingAs($this->pro())->get(route('dashboard'))->assertOk()->getContent();

        foreach (['Missions', 'Mission requests', 'My missions', 'Missions I offer', 'My showcase', 'Real estate', 'My properties', 'Add a property', 'Inquiries'] as $label) {
            $this->assertStringContainsString($label, $html, $label);
        }

        $this->assertStringContainsString(route('dash.requests'), $html);
        $this->assertStringContainsString(route('provider.properties.index'), $html);
    }

    public function test_the_requests_entry_opens_the_requests_tab_and_offers_adding_a_mission(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->get(route('dash.requests'))->assertOk()->assertSee('Mission requests')->assertSee('Add a mission');
        $this->actingAs($pro)->get(route('dash.jobs'))->assertOk()->assertSee('My missions');
        $this->actingAs($pro)->get(route('dash.my-services'))->assertOk()->assertSee('Missions I offer')->assertSee('Add a mission');
    }

    public function test_properties_pages_use_the_dashboard_shell(): void
    {
        $pro = $this->pro();

        foreach (['provider.properties.index', 'provider.properties.create', 'provider.properties.inquiries'] as $name) {
            $this->actingAs($pro)->get(route($name))->assertOk()->assertSee('ac-shell', false);
        }
    }

    public function test_a_client_cannot_open_the_missions_requests_page(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(route('dash.requests'))->assertForbidden();
    }
}
