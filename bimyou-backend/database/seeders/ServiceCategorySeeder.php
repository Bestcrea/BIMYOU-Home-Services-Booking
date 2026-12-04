<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceCategorySeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const CATEGORIES = [
        'Engineers',
        'Plumbers',
        'Painters & Decorators',
        'Electricians',
        'Construction & Structural Engineers',
        'All Tradespeople',
        // More trades (added after the first release).
        'Masons & Builders',
        'Carpenters & Joiners',
        'Tilers & Flooring',
        'Plasterers & False Ceilings',
        'Locksmiths',
        'Welders & Metalworkers',
        'Aluminium & Glass Fitters',
        'Air Conditioning & Heating',
        'Appliance Repair',
        'Home Cleaning',
        'Gardeners & Landscaping',
        'Pool Maintenance',
        'Movers & Furniture Transport',
        'Pest Control',
        'Waterproofing & Roofing',
        'Security & Surveillance Systems',
        'Solar Panels & Water Heaters',
        'Architects & Interior Designers',
        'Land Surveyors',
        'Upholstery & Curtains',
        // Selling land and houses (leads to the property listings for sale).
        ServiceCategory::REAL_ESTATE_NAME,
    ];

    /**
     * Specialisms of the real-estate category (each one opens the matching listings).
     *
     * @var list<string>
     */
    private const REAL_ESTATE_CHILDREN = [
        'Land for Sale',
        'Houses for Sale',
        'Villas for Sale',
        'Apartments for Sale',
        'Riads for Sale',
        'Farms for Sale',
    ];

    /**
     * Seed the top-level service categories and their specialisms.
     * Safe to run again: existing rows are updated, never duplicated.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            ServiceCategory::query()->updateOrCreate(
                ['slug' => $this->slugFor($name)],
                [
                    'name' => $name,
                    'icon' => 'icons/'.$this->slugFor($name).'.svg',
                    'parent_id' => null,
                ],
            );
        }

        $this->children(ServiceCategory::REAL_ESTATE_SLUG, ServiceCategory::REAL_ESTATE_SLUG.'-', self::REAL_ESTATE_CHILDREN);
    }

    /**
     * The slug of a top-level category (the real-estate one is fixed by a constant).
     */
    private function slugFor(string $name): string
    {
        return $name === ServiceCategory::REAL_ESTATE_NAME
            ? ServiceCategory::REAL_ESTATE_SLUG
            : Str::slug($name);
    }

    /**
     * @param  list<string>  $names
     */
    private function children(string $parentSlug, string $prefix, array $names): void
    {
        $parent = ServiceCategory::query()->where('slug', $parentSlug)->firstOrFail();

        foreach ($names as $name) {
            ServiceCategory::query()->updateOrCreate(
                ['slug' => $prefix.Str::slug($name)],
                [
                    'name' => $name,
                    'icon' => null,
                    'parent_id' => $parent->id,
                ],
            );
        }
    }
}
