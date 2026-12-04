<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealEstateFeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_estate_is_one_percent_and_services_stay_ten(): void
    {
        $this->assertSame(1.0, Pricing::realEstatePct());
        $this->assertSame(10.0, Pricing::pct());
        // The services rule is untouched: 100 -> 110.
        $this->assertSame(11000, Pricing::total(10000));
    }

    public function test_the_public_pricing_endpoint_gives_both_rates(): void
    {
        $this->getJson('/api/v1/pricing')
            ->assertOk()
            ->assertJsonPath('data.commission_pct', 10)
            ->assertJsonPath('data.real_estate_commission_pct', 1);
    }

    public function test_the_rate_can_be_changed_from_the_configuration(): void
    {
        config(['bimyou.real_estate_fee_pct' => 2]);

        $this->getJson('/api/v1/pricing')->assertJsonPath('data.real_estate_commission_pct', 2);
    }

    public function test_the_faq_and_home_tell_agents_the_real_estate_rate(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('commission on the real estate branch is 1%, against 10% for home services');

        $this->withUnencryptedCookie('bimyon_locale', 'fr')->get(route('faq'))
            ->assertSee('branche immobilière est de 1 %, contre 10 %', false);

        $this->withUnencryptedCookie('bimyon_locale', 'en')->get('/')
            ->assertSee('Real estate commission: 1%.');
    }
}
