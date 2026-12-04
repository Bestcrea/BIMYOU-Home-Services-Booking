<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'sender_id' => User::factory(),
            'body' => fake()->sentence(),
            'attachment_path' => null,
        ];
    }

    public function withAttachment(): static
    {
        return $this->state(fn (array $attributes) => [
            'attachment_path' => 'messages/'.fake()->uuid().'.jpg',
        ]);
    }
}
