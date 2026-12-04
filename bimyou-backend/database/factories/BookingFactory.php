<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => User::factory()->client(),
            'tradesperson_id' => User::factory()->tradesperson(),
            'category_id' => ServiceCategory::factory(),
            'description' => fake()->sentence(12),
            'address' => fake()->streetAddress().', '.fake()->city().', France',
            'lat' => fake()->latitude(43.0, 49.0),
            'lng' => fake()->longitude(-1.0, 7.0),
            'scheduled_at' => fake()->dateTimeBetween('+1 day', '+3 weeks'),
            'status' => BookingStatus::Pending,
        ];
    }

    public function unmatched(): static
    {
        return $this->state(fn (array $attributes) => [
            'tradesperson_id' => null,
            'status' => BookingStatus::Pending,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Accepted,
            'tradesperson_id' => $attributes['tradesperson_id'] ?? User::factory()->tradesperson(),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::InProgress,
            'tradesperson_id' => $attributes['tradesperson_id'] ?? User::factory()->tradesperson(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Completed,
            'scheduled_at' => fake()->dateTimeBetween('-3 weeks', '-1 day'),
            'tradesperson_id' => $attributes['tradesperson_id'] ?? User::factory()->tradesperson(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Cancelled,
        ]);
    }

    public function disputed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Disputed,
            'tradesperson_id' => $attributes['tradesperson_id'] ?? User::factory()->tradesperson(),
        ]);
    }
}
