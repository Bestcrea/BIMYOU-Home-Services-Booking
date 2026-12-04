<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $listing = fake()->randomElement(PropertyListingType::cases());
        $type = fake()->randomElement([PropertyType::Apartment, PropertyType::Villa, PropertyType::House, PropertyType::Shop]);

        return [
            'user_id' => User::factory()->tradesperson(),
            'title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->paragraphs(2, true),
            'listing_type' => $listing,
            'property_type' => $type,
            'status' => PropertyStatus::Published,
            'price_minor' => $listing === PropertyListingType::Rent
                ? fake()->numberBetween(300000, 1500000)
                : fake()->numberBetween(30000000, 400000000),
            'city' => fake()->randomElement(['Casablanca', 'Rabat', 'Marrakech', 'Tangier']),
            'district' => fake()->streetName(),
            'address' => null,
            'lat' => null,
            'lng' => null,
            'surface_m2' => fake()->numberBetween(40, 400),
            'land_area_m2' => null,
            'bedrooms' => fake()->numberBetween(1, 5),
            'bathrooms' => fake()->numberBetween(1, 3),
            'floor' => null,
            'year_built' => fake()->numberBetween(1990, 2025),
            'amenities' => fake()->randomElements(array_map(fn (PropertyAmenity $a) => $a->value, PropertyAmenity::cases()), 3),
            'is_featured' => false,
            'views_count' => 0,
            'published_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => PropertyStatus::Pending, 'published_at' => null]);
    }

    public function rejected(string $reason = 'Photos are missing.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyStatus::Rejected,
            'rejection_reason' => $reason,
            'published_at' => null,
            'reviewed_at' => now(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => ['status' => PropertyStatus::Archived]);
    }

    public function sale(): static
    {
        return $this->state(fn (array $attributes) => [
            'listing_type' => PropertyListingType::Sale,
            'price_minor' => 85000000,
        ]);
    }

    public function rent(): static
    {
        return $this->state(fn (array $attributes) => [
            'listing_type' => PropertyListingType::Rent,
            'price_minor' => 650000,
        ]);
    }

    public function land(): static
    {
        return $this->state(fn (array $attributes) => [
            'property_type' => PropertyType::Land,
            'listing_type' => PropertyListingType::Sale,
            'bedrooms' => null,
            'bathrooms' => null,
            'surface_m2' => null,
            'land_area_m2' => fake()->numberBetween(200, 5000),
            'year_built' => null,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }
}
