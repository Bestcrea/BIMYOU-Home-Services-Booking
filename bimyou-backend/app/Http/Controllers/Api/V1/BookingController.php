<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\VerificationStatus;
use App\Events\BookingStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookingsRequest;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Http\Requests\Api\V1\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\User;
use App\Policies\BookingStatusPolicy;
use App\Services\BookingNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingNotificationService $notifications,
        private readonly BookingStatusPolicy $statusPolicy,
    ) {}

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $this->authorize('create', Booking::class);

        $tradespersonId = $request->filled('tradesperson_id')
            ? $request->integer('tradesperson_id')
            : null;

        if ($tradespersonId !== null) {
            $this->assertAssignableTradesperson($tradespersonId, $request->integer('category_id'));
        }

        $booking = Booking::query()->create([
            'client_id' => $request->user()?->id,
            'tradesperson_id' => $tradespersonId,
            'category_id' => $request->integer('category_id'),
            'description' => $request->string('description')->toString(),
            'address' => $request->string('address')->toString(),
            'lat' => $request->input('lat'),
            'lng' => $request->input('lng'),
            'scheduled_at' => $request->date('scheduled_at'),
            'status' => BookingStatus::Pending,
        ]);

        $this->notifications->notifyNewBooking($booking);

        return (new BookingResource($booking->load(['category', 'client', 'tradesperson', 'payment', 'review'])))
            ->response()
            ->setStatusCode(201);
    }

    public function clientIndex(IndexBookingsRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewClientList', Booking::class);

        $bookings = Booking::query()
            ->where('client_id', $request->user()?->id)
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString()),
            )
            ->with(['category', 'client', 'tradesperson', 'payment', 'review'])
            ->latest()
            ->get();

        return BookingResource::collection($bookings);
    }

    public function tradespersonIndex(IndexBookingsRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewTradespersonList', Booking::class);

        $bookings = Booking::query()
            ->where('tradesperson_id', $request->user()?->id)
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString()),
            )
            ->with(['category', 'client', 'tradesperson', 'payment', 'review'])
            ->latest()
            ->get();

        return BookingResource::collection($bookings);
    }

    public function show(Booking $booking): BookingResource
    {
        $this->authorize('view', $booking);

        return new BookingResource($booking->load(['category', 'client', 'tradesperson', 'payment', 'review']));
    }

    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): BookingResource
    {
        $to = $request->status();
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $this->statusPolicy->assertTransition($booking, $to);
        $this->authorize('updateStatus', [$booking, $to]);

        if ($to === BookingStatus::Accepted && $booking->tradesperson_id === null) {
            $booking->tradesperson_id = $user->id;
        }

        $booking->status = $to;
        $booking->save();

        $this->notifications->notifyStatusChanged($booking, $user);
        BookingStatusUpdated::dispatch($booking);

        return new BookingResource($booking->fresh(['category', 'client', 'tradesperson', 'payment', 'review']));
    }

    private function assertAssignableTradesperson(int $userId, int $categoryId): void
    {
        $tradesperson = User::query()
            ->where('id', $userId)
            ->where('status', \App\Enums\UserStatus::Active->value)
            ->whereHas(
                'tradespersonProfile',
                fn ($query) => $query->where('verification_status', VerificationStatus::Approved),
            )
            ->first();

        if (! $tradesperson instanceof User) {
            throw ValidationException::withMessages([
                'tradesperson_id' => [__('api.tradesperson_not_approved')],
            ]);
        }

        // Without an active, priced service for this category the booking could
        // never be paid (BookingAmountResolver would fail at capture time).
        $offersCategory = $tradesperson->tradespersonProfile
            ->services()
            ->where('category_id', $categoryId)
            ->where('is_active', true)
            ->exists();

        if (! $offersCategory) {
            throw ValidationException::withMessages([
                'tradesperson_id' => [__('api.tradesperson_no_service')],
            ]);
        }
    }
}
