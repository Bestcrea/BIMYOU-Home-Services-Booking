<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Offer;
use App\Models\Slider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sliders_endpoint_only_returns_active_ones_ordered_by_sort_order(): void
    {
        Slider::factory()->create(['sort_order' => 2, 'title' => 'Second']);
        Slider::factory()->create(['sort_order' => 1, 'title' => 'First']);
        Slider::factory()->inactive()->create(['sort_order' => 0, 'title' => 'Hidden']);

        $this->getJson('/api/v1/marketing/sliders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'First')
            ->assertJsonPath('data.1.title', 'Second');
    }

    public function test_offers_endpoint_excludes_expired_and_inactive_offers(): void
    {
        Offer::factory()->create(['title' => 'Live offer']);
        Offer::factory()->expired()->create(['title' => 'Expired offer']);
        Offer::factory()->inactive()->create(['title' => 'Disabled offer']);

        $this->getJson('/api/v1/marketing/offers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Live offer');
    }

    public function test_coupon_validation_rejects_unknown_code(): void
    {
        $this->postJson('/api/v1/coupons/validate', ['code' => 'NOPE', 'booking_amount' => 10000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_coupon_validation_rejects_expired_and_exhausted_codes_with_a_clear_reason(): void
    {
        $expired = Coupon::factory()->expired()->create(['code' => 'EXPIRED10']);
        $exhausted = Coupon::factory()->exhausted()->create(['code' => 'GONE10']);

        $this->postJson('/api/v1/coupons/validate', ['code' => $expired->code, 'booking_amount' => 10000])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'This coupon has expired.');

        $this->postJson('/api/v1/coupons/validate', ['code' => $exhausted->code, 'booking_amount' => 10000])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'This coupon has been fully redeemed.');
    }

    public function test_coupon_validation_applies_percent_and_fixed_discounts_correctly(): void
    {
        $percent = Coupon::factory()->create(['code' => 'TEN10', 'discount_value' => 1000]); // 10%
        $fixed = Coupon::factory()->fixed(1500)->create(['code' => 'FIXED15']);

        $this->postJson('/api/v1/coupons/validate', ['code' => 'ten10', 'booking_amount' => 10000])
            ->assertOk()
            ->assertJsonPath('data.discount', 1000)
            ->assertJsonPath('data.amount', 9000);

        $this->postJson('/api/v1/coupons/validate', ['code' => $fixed->code, 'booking_amount' => 10000])
            ->assertOk()
            ->assertJsonPath('data.discount', 1500)
            ->assertJsonPath('data.amount', 8500);
    }
}
