<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyInquiryType;
use App\Enums\PropertyListingType;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePropertyInquiryRequest;
use App\Models\Property;
use App\Services\PropertyService;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Public real-estate pages: search, listing details and the contact / visit request form.
 */
class PropertyController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly PropertyService $properties) {}

    public function index(Request $request): View
    {
        $input = [
            'listing_type' => $this->text($request->query('listing_type')),
            'property_type' => $this->text($request->query('property_type')),
            'city' => $this->text($request->query('city')),
            'q' => mb_substr($this->text($request->query('q')), 0, 60),
            'min_price' => $this->text($request->query('min_price')),
            'max_price' => $this->text($request->query('max_price')),
            'bedrooms' => $this->text($request->query('bedrooms')),
            'min_surface' => $this->text($request->query('min_surface')),
            'sort' => $this->text($request->query('sort')),
        ];

        // Prices are typed in major units on the page and stored in minor units.
        $filters = $input;
        foreach (['min_price', 'max_price'] as $key) {
            $filters[$key] = is_numeric($input[$key]) ? (int) round((float) $input[$key] * 100) : null;
        }

        $listings = Property::query()
            ->published()
            ->filter($filters)
            ->with('images')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $cities = collect(PublicSite::cities())
            ->merge(Property::query()->published()->distinct()->pluck('city'))
            ->unique()
            ->sort()
            ->values();

        $isFiltered = collect($input)->except('sort')->filter(fn (string $v): bool => $v !== '')->isNotEmpty();

        return view('public.properties.index', [
            'listings' => $listings,
            'input' => $input,
            'cities' => $cities,
            'listingTypes' => PropertyListingType::cases(),
            'propertyTypes' => PropertyType::cases(),
            'isFiltered' => $isFiltered || $listings->currentPage() > 1,
        ]);
    }

    public function show(Request $request, Property $property): View
    {
        abort_unless(Gate::allows('view', $property), 404);

        $property->load(['images', 'owner.agentProfile']);

        if ($property->isPublished()) {
            $this->properties->trackView($property, $request->user());
        }

        $related = Property::query()
            ->published()
            ->whereKeyNot($property->id)
            ->where('city', $property->city)
            ->where('listing_type', $property->listing_type->value)
            ->with('images')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('public.properties.show', [
            'property' => $property,
            'related' => $related,
            'ownerProfile' => $property->owner ? PublicSite::publicProfile($property->owner) : null,
            'isOwner' => $request->user()?->id === $property->user_id,
            'amenities' => $property->amenityList(),
            'allAmenities' => PropertyAmenity::cases(),
            'inquiryTypes' => PropertyInquiryType::cases(),
        ]);
    }

    public function inquire(StorePropertyInquiryRequest $request, Property $property): RedirectResponse
    {
        abort_unless($property->isPublished(), 404);

        $this->properties->inquire($property, $request->inquiryData(), $request->sender());

        return redirect()
            ->to(route('properties.show', $property->slug).'#contact')
            ->with('status', 'Your message has been sent to the owner.');
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
