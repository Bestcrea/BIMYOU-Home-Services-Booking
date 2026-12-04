<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyInquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyInquiryResource;
use App\Models\PropertyInquiry;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Messages and visit requests received on the signed-in professional's listings.
 */
class TradespersonPropertyInquiryController extends Controller
{
    public function __construct(private readonly PropertyService $properties) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->canPublishProperties(), 403);

        $query = PropertyInquiry::query()
            ->whereHas('property', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('property:id,title')
            ->latest('id');

        $status = PropertyInquiryStatus::tryFrom((string) $request->query('status'));

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return PropertyInquiryResource::collection($query->paginate(20)->withQueryString());
    }

    /**
     * Accept or decline a visit request (the client is notified).
     */
    public function respond(Request $request, PropertyInquiry $inquiry): PropertyInquiryResource
    {
        $this->authorize('update', $inquiry);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:accepted,declined'],
            'note' => ['nullable', 'string', 'max:500'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $inquiry = $this->properties->respondToInquiry(
            $inquiry,
            PropertyInquiryStatus::from($data['status']),
            $data['note'] ?? null,
            isset($data['scheduled_at']) ? \Illuminate\Support\Carbon::parse($data['scheduled_at']) : null,
        );

        return new PropertyInquiryResource($inquiry->load('property:id,title,city'));
    }

    public function markRead(PropertyInquiry $inquiry): PropertyInquiryResource
    {
        $this->authorize('update', $inquiry);

        return new PropertyInquiryResource($this->properties->markInquiryRead($inquiry)->load('property:id,title'));
    }
}
