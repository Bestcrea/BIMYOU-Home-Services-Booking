<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(4000, 25000);
        $platformFee = (int) round($amount * 0.15);

        return [
            'booking_id' => Booking::factory(),
            'amount' => $amount,
            'platform_fee' => $platformFee,
            'payout_amount' => $amount - $platformFee,
            'status' => PaymentStatus::Pending,
            'provider' => 'stripe',
            'provider_ref' => null,
            'paid_at' => null,
        ];
    }

    public function captured(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Captured,
            'provider_ref' => 'pi_'.fake()->bothify('????????????????????'),
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Failed,
            'provider_ref' => 'pi_'.fake()->bothify('????????????????????'),
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Refunded,
            'provider_ref' => 're_'.fake()->bothify('????????????????????'),
            'paid_at' => now()->subDay(),
        ]);
    }
}
