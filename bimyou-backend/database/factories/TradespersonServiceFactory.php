<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PriceType;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradespersonService>
 */
class TradespersonServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $priceType = fake()->randomElement(PriceType::cases());

        return [
            'tradesperson_id' => TradespersonProfile::factory(),
            'category_id' => ServiceCategory::factory(),
            'price_type' => $priceType,
            'base_price' => $priceType === PriceType::Quote ? 0 : fake()->numberBetween(2500, 15000),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
