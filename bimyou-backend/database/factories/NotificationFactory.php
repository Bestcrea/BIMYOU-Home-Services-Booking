<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement([
                'booking.created',
                'booking.accepted',
                'booking.completed',
                'message.received',
                'payment.captured',
            ]),
            'payload' => [
                'title' => fake()->sentence(4),
                'body' => fake()->sentence(),
            ],
            'read_at' => fake()->optional(0.4)->dateTimeBetween('-1 week'),
        ];
    }

    public function unread(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => null,
        ]);
    }
}
