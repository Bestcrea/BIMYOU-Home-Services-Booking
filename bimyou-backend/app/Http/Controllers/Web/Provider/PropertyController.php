<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Provider;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StorePropertyRequest;
use App\Http\Requests\Web\UpdatePropertyRequest;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\User;
use App\Services\PropertyService;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The professional's own listings (website). Everything here requires a tradesperson account.
 */
class PropertyController extends Controller
{
    public function __construct(private readonly PropertyService $properties) {}

    public function index(Request $request): View
    {
        $user = $this->professional($request);

        $listings = $user->properties()
            ->with('images')
            ->withCount([
                'inquiries',
                'inquiries as new_inquiries_count' => fn ($q) => $q->where('status', PropertyInquiryStatus::New->value),
            ])
            ->latest('id')
            ->get();

        return view('public.provider.properties.index', [
            'listings' => $listings,
            'newInquiries' => $listings->sum('new_inquiries_count'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->professional($request);
        $this->authorize('create', Property::class);

        return $this->form(null);
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $this->properties->create($request->user(), $request->propertyAttributes(), $request->newImages());

        return redirect()
            ->route('provider.properties.index')
            ->with('status', 'Your listing was submitted. It will appear on the site once our team approves it.');
    }

    public function edit(Request $request, Property $property): View
    {
        $this->professional($request);
        $this->authorize('update', $property);

        return $this->form($property->load('images'));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $this->properties->update(
            $property,
            $request->propertyAttributes(),
            $request->newImages(),
            $request->removedImageIds(),
        );

        return redirect()
            ->route('provider.properties.index')
            ->with('status', 'Your listing was updated and sent for review.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        $this->professional($request);
        $this->authorize('delete', $property);

        $property->delete();

        return redirect()->route('provider.properties.index')->with('status', 'Listing deleted.');
    }

    public function archive(Request $request, Property $property): RedirectResponse
    {
        $this->professional($request);
        $this->authorize('update', $property);

        $this->properties->archive($property);

        return redirect()->route('provider.properties.index')->with('status', 'Listing archived.');
    }

    public function reopen(Request $request, Property $property): RedirectResponse
    {
        $this->professional($request);
        $this->authorize('update', $property);

        if ($property->status === PropertyStatus::Archived) {
            $this->properties->reopen($property);
        }

        return redirect()->route('provider.properties.index')->with('status', 'Your listing was sent for review.');
    }

    public function inquiries(Request $request): View
    {
        $user = $this->professional($request);

        $inquiries = PropertyInquiry::query()
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->with('property:id,title,slug')
            ->latest('id')
            ->paginate(20);

        return view('public.provider.properties.inquiries', ['inquiries' => $inquiries]);
    }

    /**
     * Accept or decline a visit request: the client is notified.
     */
    public function respondToInquiry(Request $request, PropertyInquiry $inquiry): RedirectResponse
    {
        $this->professional($request);
        $this->authorize('update', $inquiry);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:accepted,declined'],
            'note' => ['nullable', 'string', 'max:500'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $this->properties->respondToInquiry(
            $inquiry,
            PropertyInquiryStatus::from($data['status']),
            $data['note'] ?? null,
            isset($data['scheduled_at']) ? \Illuminate\Support\Carbon::parse($data['scheduled_at']) : null,
        );

        return back()->with('status', $data['status'] === 'accepted' ? 'Visit accepted. The client was notified.' : 'Visit declined. The client was notified.');
    }

    public function markInquiryRead(Request $request, PropertyInquiry $inquiry): RedirectResponse
    {
        $this->professional($request);
        $this->authorize('update', $inquiry);

        $this->properties->markInquiryRead($inquiry);

        return back();
    }

    private function form(?Property $property): View
    {
        return view('public.provider.properties.form', [
            'property' => $property,
            'listingTypes' => PropertyListingType::cases(),
            'propertyTypes' => PropertyType::cases(),
            'amenityOptions' => PropertyAmenity::cases(),
            'cities' => PublicSite::cities(),
            'maxImages' => (int) config('bimyou.properties.max_images', 12),
            'maxImageKb' => (int) config('bimyou.properties.max_image_kb', 5120),
        ]);
    }

    private function professional(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->canPublishProperties(), 403);

        return $user;
    }
}
