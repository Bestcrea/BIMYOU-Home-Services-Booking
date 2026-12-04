<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyInquiryType;
use App\Models\Property;
use App\Models\PropertyInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyInquiry>
 */
class PropertyInquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'user_id' => null,
            'type' => PropertyInquiryType::Message,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => null,
            'message' => fake()->sentence(12),
            'preferred_at' => null,
            'status' => PropertyInquiryStatus::New,
            'read_at' => null,
        ];
    }

    public function visit(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PropertyInquiryType::Visit,
            'preferred_at' => now()->addDays(3),
        ]);
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyInquiryStatus::Read,
            'read_at' => now(),
        ]);
    }
}
