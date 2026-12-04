<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePropertyRequest;
use App\Http\Requests\Api\V1\UpdatePropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * Listings managed by the signed-in professional (any status).
 */
class TradespersonPropertyController extends Controller
{
    public function __construct(private readonly PropertyService $properties) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->canPublishProperties(), 403);

        $query = $request->user()->properties()
            ->with('images')
            ->withCount('inquiries')
            ->latest('id');

        $status = PropertyStatus::tryFrom((string) $request->query('status'));

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return PropertyResource::collection($query->paginate(20)->withQueryString());
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $property = $this->properties->create($request->user(), $request->propertyAttributes(), $request->newImages());

        return (new PropertyResource($property->loadCount('inquiries')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Property $property): PropertyResource
    {
        $this->authorize('update', $property);

        return new PropertyResource($property->load('images')->loadCount('inquiries'));
    }

    public function update(UpdatePropertyRequest $request, Property $property): PropertyResource
    {
        $updated = $this->properties->update(
            $property,
            $request->propertyAttributes(),
            $request->newImages(),
            $request->removedImageIds(),
        );

        return new PropertyResource($updated->loadCount('inquiries'));
    }

    public function destroy(Property $property): JsonResponse
    {
        $this->authorize('delete', $property);

        $property->delete();

        return response()->json(status: 204);
    }

    /**
     * Mark as sold / rented, or take the listing offline.
     */
    public function archive(Property $property): PropertyResource
    {
        $this->authorize('update', $property);

        return new PropertyResource($this->properties->archive($property)->load('images'));
    }

    /**
     * The deal is done: mark the listing as sold (sale) or rented (rental).
     */
    public function close(Request $request, Property $property): PropertyResource
    {
        $this->authorize('update', $property);

        $status = PropertyStatus::tryFrom((string) $request->input('status'));

        if (! in_array($status, [PropertyStatus::Sold, PropertyStatus::Rented], true)) {
            throw ValidationException::withMessages(['status' => __('Choose sold or rented.')]);
        }

        return new PropertyResource($this->properties->close($property, $status)->load('images')->loadCount('inquiries'));
    }

    /**
     * Put an archived, sold or rented listing back online (or into review).
     */
    public function reopen(Property $property): PropertyResource
    {
        $this->authorize('update', $property);

        if (! in_array($property->status, [PropertyStatus::Archived, PropertyStatus::Sold, PropertyStatus::Rented], true)) {
            throw ValidationException::withMessages(['status' => __('Only archived listings can be reopened.')]);
        }

        return new PropertyResource($this->properties->reopen($property)->load('images'));
    }
}
