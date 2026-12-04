<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyInquiryType;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyInquiry;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Business rules of the real-estate module, shared by the website, the API and the admin panel.
 */
class PropertyService
{
    public function __construct(private readonly PropertyNotificationService $notifications) {}

    /**
     * New listings always start "pending": nothing is public before an admin approves it.
     *
     * @param  array<string, mixed>  $attributes  Validated attributes (price in minor units)
     * @param  list<UploadedFile>  $images
     */
    public function create(User $owner, array $attributes, array $images = []): Property
    {
        $limit = (int) config('bimyou.properties.max_per_user', 50);

        if ($owner->properties()->count() >= $limit) {
            throw ValidationException::withMessages([
                'title' => __('You have reached the limit of :count listings.', ['count' => $limit]),
            ]);
        }

        return DB::transaction(function () use ($owner, $attributes, $images): Property {
            $property = new Property($attributes);
            $property->user_id = $owner->id;
            $this->applyInitialStatus($property, $owner);
            $property->save();

            $this->storeImages($property, $images);

            return $property->load('images');
        });
    }

    /**
     * Editing sends a published or rejected listing back to review (the admin team
     * must not approve one version and see another go live). Archived listings are
     * reopened first.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<UploadedFile>  $newImages
     * @param  list<int>  $removeImageIds
     */
    public function update(Property $property, array $attributes, array $newImages = [], array $removeImageIds = []): Property
    {
        if ($property->status === PropertyStatus::Archived) {
            throw ValidationException::withMessages([
                'status' => __('Reopen this listing before editing it.'),
            ]);
        }

        return DB::transaction(function () use ($property, $attributes, $newImages, $removeImageIds): Property {
            $property->fill($attributes);

            if ($this->autoPublishes($property->owner)) {
                // Trusted owner: the edited listing stays online.
                $property->status = PropertyStatus::Published;
                $property->rejection_reason = null;
                $property->published_at ??= now();
            } elseif ($property->status !== PropertyStatus::Pending) {
                $property->status = PropertyStatus::Pending;
                $property->rejection_reason = null;
                $property->published_at = null;
            }

            $property->save();

            if ($removeImageIds !== []) {
                $this->removeImages($property, $removeImageIds);
            }

            $this->storeImages($property, $newImages);

            return $property->load('images');
        });
    }

    /**
     * Listings of professionals and agents whose profile is approved go online
     * at once (config bimyou.properties.auto_publish); the admin team can still
     * reject or unpublish them afterwards. Everyone else waits for review.
     */
    public function autoPublishes(?User $owner): bool
    {
        if ($owner === null || ! config('bimyou.properties.auto_publish')) {
            return false;
        }

        $status = $owner->isAgent()
            ? $owner->agentProfile?->verification_status
            : $owner->tradespersonProfile?->verification_status;

        return $status === \App\Enums\VerificationStatus::Approved;
    }

    private function applyInitialStatus(Property $property, User $owner): void
    {
        if ($this->autoPublishes($owner)) {
            $property->status = PropertyStatus::Published;
            $property->published_at = now();

            return;
        }

        $property->status = PropertyStatus::Pending;
    }

    /**
     * The owner closes the deal: sold (sale) or rented (rental). The listing
     * leaves the public catalogue but stays in the owner's statistics.
     */
    public function close(Property $property, PropertyStatus $outcome): Property
    {
        $valid = $property->listing_type->value === 'rent' ? PropertyStatus::Rented : PropertyStatus::Sold;

        if ($outcome !== $valid) {
            throw ValidationException::withMessages([
                'status' => __('This listing cannot be marked as :status.', ['status' => strtolower($outcome->label())]),
            ]);
        }

        $property->forceFill(['status' => $outcome])->save();

        return $property;
    }

    /**
     * Number of photos the listing may still receive.
     */
    public function remainingImageSlots(Property $property): int
    {
        return max(0, (int) config('bimyou.properties.max_images', 12) - $property->images()->count());
    }

    /**
     * @param  list<UploadedFile>  $images
     */
    public function storeImages(Property $property, array $images): void
    {
        $order = (int) $property->images()->max('sort_order');

        foreach ($images as $file) {
            $path = $file->store('properties/'.$property->id, Uploads::disk());

            if ($path === false) {
                continue;
            }

            PropertyImage::query()->create([
                'property_id' => $property->id,
                'path' => $path,
                'sort_order' => ++$order,
            ]);
        }
    }

    /**
     * @param  list<int>  $ids
     */
    public function removeImages(Property $property, array $ids): void
    {
        $property->images()->whereIn('id', $ids)->get()->each(function (PropertyImage $image): void {
            Storage::disk(Uploads::disk())->delete($image->path);
            $image->delete();
        });
    }

    /**
     * The owner marks the property as sold / rented (or simply takes it offline).
     */
    public function archive(Property $property): Property
    {
        $property->forceFill(['status' => PropertyStatus::Archived])->save();

        return $property;
    }

    /**
     * Reopening puts the listing back into the review queue.
     */
    public function reopen(Property $property): Property
    {
        $property->forceFill([
            'status' => PropertyStatus::Pending,
            'rejection_reason' => null,
            'published_at' => null,
        ]);
        $this->applyInitialStatus($property, $property->owner);
        $property->save();

        return $property;
    }

    public function approve(Property $property, User $admin): Property
    {
        $property->forceFill([
            'status' => PropertyStatus::Published,
            'rejection_reason' => null,
            'published_at' => $property->published_at ?? now(),
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ])->save();

        $this->notifications->reviewed($property);

        return $property;
    }

    public function reject(Property $property, User $admin, ?string $reason = null): Property
    {
        $property->forceFill([
            'status' => PropertyStatus::Rejected,
            'rejection_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'published_at' => null,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ])->save();

        $this->notifications->reviewed($property);

        return $property;
    }

    /**
     * A visitor's message or visit request, sent to the owner. Owners cannot write to themselves.
     *
     * @param  array<string, mixed>  $data  Validated inquiry attributes
     */
    public function inquire(Property $property, array $data, ?User $sender): PropertyInquiry
    {
        if (! $property->isPublished()) {
            abort(404);
        }

        if ($sender !== null && $sender->id === $property->user_id) {
            throw ValidationException::withMessages([
                'message' => __('You cannot send an inquiry about your own listing.'),
            ]);
        }

        $inquiry = PropertyInquiry::query()->create([
            'property_id' => $property->id,
            'user_id' => $sender?->id,
            'type' => $data['type'] ?? PropertyInquiryType::Message->value,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'],
            'preferred_at' => $data['preferred_at'] ?? null,
        ]);

        $this->notifications->inquiryReceived($inquiry);

        return $inquiry;
    }

    /**
     * The agent answers a visit request: accepted (optionally with the
     * confirmed date and time) or declined. The client is notified.
     */
    public function respondToInquiry(PropertyInquiry $inquiry, PropertyInquiryStatus $answer, ?string $note, ?\Carbon\CarbonInterface $scheduledAt): PropertyInquiry
    {
        if ($inquiry->type !== PropertyInquiryType::Visit) {
            throw ValidationException::withMessages(['status' => __('Only visit requests can be accepted or declined.')]);
        }

        if (! in_array($answer, [PropertyInquiryStatus::Accepted, PropertyInquiryStatus::Declined], true)) {
            throw ValidationException::withMessages(['status' => __('Choose accepted or declined.')]);
        }

        $inquiry->forceFill([
            'status' => $answer,
            'response_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'scheduled_at' => $answer === PropertyInquiryStatus::Accepted ? ($scheduledAt ?? $inquiry->preferred_at) : null,
            'read_at' => $inquiry->read_at ?? now(),
            'responded_at' => now(),
        ])->save();

        $this->notifications->visitAnswered($inquiry);

        return $inquiry;
    }

    public function markInquiryRead(PropertyInquiry $inquiry): PropertyInquiry
    {
        if ($inquiry->status === PropertyInquiryStatus::New) {
            $inquiry->forceFill(['status' => PropertyInquiryStatus::Read, 'read_at' => now()])->save();
        }

        return $inquiry;
    }

    /**
     * Count a view unless it is the owner looking at their own listing.
     */
    public function trackView(Property $property, ?User $viewer): void
    {
        if ($viewer !== null && $viewer->id === $property->user_id) {
            return;
        }

        Property::query()->whereKey($property->id)->increment('views_count');
    }
}
