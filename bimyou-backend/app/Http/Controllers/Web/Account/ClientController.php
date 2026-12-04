<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Events\BookingStatusUpdated;
use App\Models\Booking;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Policies\BookingStatusPolicy;
use App\Services\BookingNotificationService;
use App\Services\ReviewService;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Client dashboard: services, bookings, favourite professionals and reviews.
 */
class ClientController extends BaseController
{
    /** Every service (category) offered on the site, with the number of professionals offering it. */
    public function services(Request $request): View
    {
        $this->client();

        $q = trim((string) $request->query('q', ''));

        $query = ServiceCategory::query()->whereNull('parent_id')->with('children')->orderBy('name');

        if ($q !== '') {
            $like = PublicSite::likeContains($q);
            $query->where(function ($w) use ($like): void {
                $w->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('children', fn ($c) => $c->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
            });
        }

        $all = $query->get();
        $realEstate = $all->first(fn (ServiceCategory $c) => $c->isRealEstate());
        $categories = $all->reject(fn (ServiceCategory $c) => $c->isRealEstate())->values();

        $counts = \Illuminate\Support\Facades\DB::table('tradesperson_services as s')
            ->join('tradesperson_profiles as p', 'p.id', '=', 's.tradesperson_id')
            ->where('s.is_active', true)
            ->where('p.verification_status', \App\Enums\VerificationStatus::Approved->value)
            ->selectRaw('s.category_id, COUNT(DISTINCT p.id) as total')
            ->groupBy('s.category_id')
            ->pluck('total', 'category_id');

        return view('account.client.services', [
            'categories' => $categories,
            'realEstate' => $realEstate,
            'counts' => $counts,
            'q' => $q,
        ]);
    }

    public function bookings(Request $request): View
    {
        $user = $this->client();

        $status = (string) $request->query('status', '');
        $valid = array_map(fn (BookingStatus $s) => $s->value, BookingStatus::cases());

        $query = Booking::query()
            ->where('client_id', $user->id)
            ->with(['category', 'tradesperson', 'payment', 'review'])
            ->latest();

        if (in_array($status, $valid, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        return view('account.client.bookings', [
            'bookings' => $query->paginate(10)->withQueryString(),
            'status' => $status,
            'statuses' => BookingStatus::cases(),
        ]);
    }

    public function cancelBooking(Booking $booking, BookingStatusPolicy $policy, BookingNotificationService $notifications): RedirectResponse
    {
        $user = $this->client();
        abort_unless($booking->client_id === $user->id, 404);

        try {
            $policy->assertTransition($booking, BookingStatus::Cancelled);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['booking' => [__('This booking can no longer be cancelled.')]]);
        }

        abort_unless(Gate::forUser($user)->allows('updateStatus', [$booking, BookingStatus::Cancelled]), 403);

        $booking->status = BookingStatus::Cancelled;
        $booking->save();

        $notifications->notifyStatusChanged($booking, $user);
        BookingStatusUpdated::dispatch($booking);

        return back()->with('status', __('Your booking was cancelled.'));
    }

    public function favorites(): View
    {
        $user = $this->client();

        $pros = $user->favoriteTradespeople()
            ->with(['tradespersonProfile.services.category'])
            ->orderBy('favorite_tradespeople.created_at', 'desc')
            ->get();

        return view('account.client.favorites', ['pros' => $pros]);
    }

    public function toggleFavorite(User $user): RedirectResponse
    {
        $client = $this->client();

        abort_unless($user->role === UserRole::Tradesperson, 404);
        abort_if(PublicSite::publicProfile($user) === null && ! $client->favoriteTradespeople()->whereKey($user->id)->exists(), 404);

        $client->favoriteTradespeople()->toggle($user->id);

        return back()->with('status', $client->favoriteTradespeople()->whereKey($user->id)->exists()
            ? __('Added to your favourites.')
            : __('Removed from your favourites.'));
    }

    public function reviews(): View
    {
        $user = $this->client();

        $toReview = Booking::query()
            ->where('client_id', $user->id)
            ->where('status', BookingStatus::Completed)
            ->whereNotNull('tradesperson_id')
            ->whereDoesntHave('review')
            ->with(['category', 'tradesperson'])
            ->latest()
            ->get();

        $reviews = Review::query()
            ->where('client_id', $user->id)
            ->with(['tradesperson', 'booking.category'])
            ->latest()
            ->get();

        return view('account.client.reviews', ['toReview' => $toReview, 'reviews' => $reviews]);
    }

    public function storeReview(Request $request, Booking $booking, ReviewService $service): RedirectResponse
    {
        $user = $this->client();
        abort_unless($booking->client_id === $user->id, 404);

        if ($booking->status !== BookingStatus::Completed) {
            throw ValidationException::withMessages(['rating' => [__('You can review a job once it is completed.')]]);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [], ['rating' => __('Rating'), 'comment' => __('Comment')]);

        $service->create($booking, $user, (int) $data['rating'], $data['comment'] ?? null);

        return redirect()->route('dash.reviews')->with('status', __('Thank you, your review was published.'));
    }
}
