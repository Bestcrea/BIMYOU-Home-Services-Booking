<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Money;
use App\Support\PublicSite;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    public function test_amounts_are_shown_in_dirhams_by_default(): void
    {
        $this->assertSame('MAD', PublicSite::currency());
        $this->assertSame('DH', PublicSite::currencyLabel());
        $this->assertSame("1 200\u{00A0}DH", Money::format(120000));
        $this->assertSame("850 000\u{00A0}DH", Money::format(85000000));
        $this->assertSame("49.50\u{00A0}DH", Money::format(4950));
    }

    public function test_a_different_currency_can_still_be_requested(): void
    {
        $this->assertSame('€45.00', Money::format(4500, 'EUR'));
        $this->assertSame("1 200\u{00A0}DH", Money::format(120000, 'MAD'));
    }

    public function test_the_payment_provider_currency_does_not_change_the_display_currency(): void
    {
        config(['services.stripe.currency' => 'eur']);

        $this->assertSame('MAD', PublicSite::currency());
    }
}
