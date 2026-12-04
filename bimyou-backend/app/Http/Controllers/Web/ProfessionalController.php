<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\TradespersonService;
use App\Models\User;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfessionalController extends Controller
{
    private const REVIEWS_PER_PAGE = 10;

    /**
     * Public profile of an approved, active professional. Mirrors what the public API
     * exposes (name, bio, experience, rating, services and reviews) and nothing else:
     * no phone, email, address, coordinates or documents.
     */
    public function show(User $user): View|RedirectResponse
    {
        $profile = PublicSite::publicProfile($user);

        abort_if($profile === null, 404);

        $services = $profile->services()
            ->active()
            ->with('category')
            ->get()
            ->sortBy(fn (TradespersonService $service): string => mb_strtolower((string) $service->category?->name))
            ->values();

        $reviews = Review::query()
            ->where('tradesperson_id', $user->id)
            ->with('client:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::REVIEWS_PER_PAGE)
            ->withQueryString()
            ->fragment('reviews');

        // A page number beyond the last page would otherwise look like "no reviews".
        if ($reviews->total() > 0 && $reviews->currentPage() > $reviews->lastPage()) {
            return redirect()->route('professionals.show', ['user' => $user->id, 'page' => $reviews->lastPage()]);
        }

        $average = $reviews->total() > 0
            ? round((float) Review::query()->where('tradesperson_id', $user->id)->avg('rating'), 1)
            : null;

        return view('public.professionals.show', [
            'user' => $user,
            'profile' => $profile,
            'services' => $services,
            'reviews' => $reviews,
            'average' => $average,
            'stores' => PublicSite::storeLinks(),
        ]);
    }
}
