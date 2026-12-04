<?php

declare(strict_types=1);

namespace App\Http\Requests\Property;

use App\Enums\LandUse;
use App\Enums\PropertyAmenity;
use App\Enums\PropertyCondition;
use App\Enums\PropertyListingType;
use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Shared validation of a property listing (website and API). Subclasses decide
 * how the price is typed (major units on the website, minor units in the API)
 * and who may submit the request.
 */
abstract class PropertyRequest extends FormRequest
{
    /** Fields copied as they are from the validated input. */
    private const PLAIN_FIELDS = [
        'title', 'description', 'listing_type', 'property_type', 'city', 'district', 'address',
        'lat', 'lng', 'surface_m2', 'land_area_m2', 'bedrooms', 'bathrooms', 'floor', 'year_built',
        'living_area_m2', 'living_rooms', 'floors_total', 'parking_spaces', 'condition', 'available_from',
        'land_use', 'frontage_m', 'road_access', 'urban_info',
    ];

    /** Fields that only make sense for buildings (not for land). */
    private const BUILDING_ONLY = ['bedrooms', 'bathrooms', 'floor', 'living_area_m2', 'living_rooms', 'floors_total', 'parking_spaces', 'condition', 'year_built'];

    /** Fields that only make sense for land. */
    private const LAND_ONLY = ['land_use', 'frontage_m', 'road_access', 'urban_info'];

    /**
     * @return list<mixed>
     */
    abstract protected function priceRules(): array;

    /**
     * Converts the validated `price` input to minor units.
     */
    abstract protected function toMinorUnits(mixed $price): int;

    /**
     * The listing being edited, or null when creating.
     */
    protected function currentProperty(): ?Property
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxImages = (int) config('bimyou.properties.max_images', 12);
        $maxKb = (int) config('bimyou.properties.max_image_kb', 5120);

        return [
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'listing_type' => ['required', Rule::enum(PropertyListingType::class)],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'price' => $this->priceRules(),
            'city' => ['required', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'surface_m2' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'land_area_m2' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'year_built' => ['nullable', 'integer', 'min:1800', 'max:'.((int) date('Y') + 5)],
            'living_area_m2' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'living_rooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'floors_total' => ['nullable', 'integer', 'min:0', 'max:200'],
            'parking_spaces' => ['nullable', 'integer', 'min:0', 'max:100'],
            'condition' => ['nullable', Rule::enum(PropertyCondition::class)],
            'available_from' => ['nullable', 'date'],
            'land_use' => ['nullable', Rule::enum(LandUse::class)],
            'frontage_m' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'road_access' => ['nullable', 'boolean'],
            'urban_info' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['nullable', 'array', 'max:'.count(PropertyAmenity::cases())],
            'amenities.*' => ['string', Rule::enum(PropertyAmenity::class)],
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = PropertyType::tryFrom((string) $this->input('property_type'));

            // Land and farms are described by their area.
            if ($type !== null && ! $type->hasRooms() && ! $this->filled('land_area_m2') && ! $this->filled('surface_m2')) {
                $validator->errors()->add('land_area_m2', __('Enter the area of the land.'));
            }

            // Photos kept + new photos must fit the limit.
            $maxImages = (int) config('bimyou.properties.max_images', 12);
            $property = $this->currentProperty();
            $existing = $property?->images()->count() ?? 0;
            $removed = $property === null ? 0 : $property->images()->whereIn('id', (array) $this->input('remove_image_ids', []))->count();
            $incoming = count((array) $this->file('images', []));

            if ($existing - $removed + $incoming > $maxImages) {
                $validator->errors()->add('images', __('A listing can have at most :count photos.', ['count' => $maxImages]));
            }
        });
    }

    /**
     * Attributes ready for PropertyService (never contains status, owner or moderation fields).
     *
     * @return array<string, mixed>
     */
    public function propertyAttributes(): array
    {
        $validated = $this->validated();
        $attributes = [];

        foreach (self::PLAIN_FIELDS as $field) {
            $value = $validated[$field] ?? null;
            $attributes[$field] = is_string($value) && trim($value) === '' ? null : $value;
        }

        foreach (['title', 'description', 'city', 'listing_type', 'property_type'] as $required) {
            $attributes[$required] = $validated[$required];
        }

        $attributes['price_minor'] = $this->toMinorUnits($validated['price']);
        $attributes['amenities'] = array_values(array_unique($validated['amenities'] ?? []));

        $type = PropertyType::from($validated['property_type']);

        // The fields of the other kind of property are dropped: a land never
        // stores bedrooms, an apartment never stores a frontage.
        foreach ($type->hasRooms() ? self::LAND_ONLY : self::BUILDING_ONLY as $field) {
            $attributes[$field] = null;
        }

        return $attributes;
    }

    /**
     * @return list<UploadedFile>
     */
    public function newImages(): array
    {
        return array_values(array_filter((array) $this->file('images', [])));
    }

    /**
     * @return list<int>
     */
    public function removedImageIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('remove_image_ids', [])));
    }
}
