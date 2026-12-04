<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function create(Booking $booking, User $client, int $rating, ?string $comment): Review
    {
        if ($booking->review !== null) {
            throw ValidationException::withMessages([
                'booking' => [__('api.review_exists')],
            ]);
        }

        if ($booking->tradesperson_id === null) {
            throw ValidationException::withMessages([
                'booking' => [__('api.review_no_tradesperson')],
            ]);
        }

        $review = Review::query()->create([
            'booking_id' => $booking->id,
            'client_id' => $client->id,
            'tradesperson_id' => $booking->tradesperson_id,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        $this->recalculateRatingAverage($booking->tradesperson_id);

        return $review->load(['client', 'booking']);
    }

    public function recalculateRatingAverage(int $tradespersonUserId): void
    {
        $average = Review::query()
            ->where('tradesperson_id', $tradespersonUserId)
            ->avg('rating');

        $profile = User::query()
            ->whereKey($tradespersonUserId)
            ->first()
            ?->tradespersonProfile;

        if ($profile === null) {
            return;
        }

        $profile->forceFill([
            'rating_avg' => round((float) $average, 2),
        ])->save();
    }

    public function remove(Review $review): void
    {
        $tradespersonId = $review->tradesperson_id;

        $review->delete();

        $this->recalculateRatingAverage($tradespersonId);
    }
}
