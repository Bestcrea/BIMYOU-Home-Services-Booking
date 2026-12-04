<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyListingType;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePropertyInquiryRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public real-estate catalogue: only published listings are visible here.
 */
class PropertyController extends Controller
{
    public function __construct(private readonly PropertyService $properties) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'listing_type' => ['nullable', 'string'],
            'property_type' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:120'],
            'max_surface' => ['nullable', 'integer', 'min:0'],
            'q' => ['nullable', 'string', 'max:60'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'min_surface' => ['nullable', 'integer', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'sort' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            // Listings of one agent (the agent page of the apps).
            'agent_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $paginator = Property::query()
            ->published()
            ->when(! empty($filters['agent_id']), fn ($q) => $q->where('user_id', (int) $filters['agent_id']))
            ->filter($filters)
            ->with(['images', 'owner:id,name,phone,avatar_path,role','owner.agentProfile'])
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return PropertyResource::collection($paginator);
    }

    public function show(Request $request, int $property): PropertyResource
    {
        $listing = Property::query()
            ->published()
            ->with(['images', 'owner:id,name,phone,avatar_path,role','owner.agentProfile'])
            ->findOrFail($property);

        $this->properties->trackView($listing, $request->user('sanctum'));

        return new PropertyResource($listing);
    }

    /**
     * Values the apps need to build the search and publish forms.
     */
    public function options(): JsonResponse
    {
        return response()->json(['data' => [
            'listing_types' => array_map(fn (PropertyListingType $t) => $t->value, PropertyListingType::cases()),
            'property_types' => array_map(fn (PropertyType $t) => ['value' => $t->value, 'has_rooms' => $t->hasRooms()], PropertyType::cases()),
            'amenities' => array_map(fn (PropertyAmenity $a) => $a->value, PropertyAmenity::cases()),
            'max_images' => (int) config('bimyou.properties.max_images', 12),
            'conditions' => array_map(fn ($c) => $c->value, \App\Enums\PropertyCondition::cases()),
            'land_uses' => array_map(fn ($u) => $u->value, \App\Enums\LandUse::cases()),
        ]]);
    }

    public function inquire(StorePropertyInquiryRequest $request, int $property): JsonResponse
    {
        $listing = Property::query()->published()->findOrFail($property);

        $inquiry = $this->properties->inquire($listing, $request->inquiryData(), $request->sender());

        return response()->json([
            'message' => __('api.property_inquiry_sent'),
            'data' => ['id' => $inquiry->id],
        ], 201);
    }
}
