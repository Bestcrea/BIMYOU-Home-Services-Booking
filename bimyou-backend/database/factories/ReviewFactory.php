<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->completed(),
            'client_id' => User::factory()->client(),
            'tradesperson_id' => User::factory()->tradesperson(),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->optional(0.8)->sentence(),
        ];
    }
}
