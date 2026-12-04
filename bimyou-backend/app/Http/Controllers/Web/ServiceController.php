<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonService;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /** Allowed values of ?sort= on a category page (anything else falls back to the default). */
    public const SORTS = ['rating', 'reviews', 'name'];

    private const PER_PAGE = 12;

    private const SERVICES_LIMIT = 24;

    private const MAX_SEARCH_LENGTH = 60;

    public function index(Request $request): View
    {
        $search = $this->searchTerm($request->query('q'));

        $all = ServiceCategory::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($children) => $children->orderBy('name')])
            ->orderBy('name')
            ->get();

        // Real estate is its own sector (listings for sale), not a trade: it is shown apart.
        $realEstate = $all->first(fn (ServiceCategory $c) => $c->isRealEstate());
        $trades = $all->reject(fn (ServiceCategory $c) => $c->isRealEstate())->values();

        $categories = $search === '' ? $trades : $trades->filter(function (ServiceCategory $c) use ($search): bool {
            $needle = mb_strtolower($search);

            return str_contains(mb_strtolower($c->name.' '.__($c->name)), $needle)
                || $c->children->contains(fn (ServiceCategory $child) => str_contains(mb_strtolower($child->name.' '.__($child->name)), $needle));
        })->values();

        // Services published by approved professionals (newest first).
        $categorySlug = (string) $request->query('category', '');
        $city = (string) $request->query('city', '');
        $selected = $categorySlug !== '' ? $trades->firstWhere('slug', $categorySlug) : null;

        $servicesQuery = TradespersonService::query()
            ->active()
            ->whereIn('tradesperson_id', PublicSite::profiles()->select('tradesperson_profiles.id'))
            ->whereHas('category', fn (Builder $c) => $c->where('slug', '!=', ServiceCategory::REAL_ESTATE_SLUG)
                ->where('slug', 'not like', ServiceCategory::REAL_ESTATE_SLUG.'-%'))
            ->with(['category', 'tradesperson.user', 'tradesperson.portfolioImages']);

        if ($selected !== null) {
            $servicesQuery->whereIn('category_id', $selected->children->pluck('id')->push($selected->id)->all());
        }

        if (in_array($city, PublicSite::cities(), true)) {
            $servicesQuery->where(function (Builder $w) use ($city): void {
                $w->where('city', $city)->orWhere(function (Builder $x) use ($city): void {
                    $x->where(fn (Builder $n) => $n->whereNull('city')->orWhere('city', ''))
                        ->whereHas('tradesperson', fn (Builder $p) => $p->where('city', $city));
                });
            });
        } else {
            $city = '';
        }

        if ($search !== '') {
            $like = PublicSite::likeContains($search);
            $servicesQuery->where(function (Builder $w) use ($like): void {
                $w->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('category', fn (Builder $c) => $c->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
            });
        }

        $servicesTotal = (clone $servicesQuery)->count();
        $services = $servicesQuery->orderByDesc('id')->limit(self::SERVICES_LIMIT)->get();

        return view('public.services.index', [
            'categories' => $categories,
            'realEstate' => $realEstate,
            'search' => $search,
            'services' => $services,
            'servicesTotal' => $servicesTotal,
            'selectedCategory' => $selected,
            'tradeOptions' => $trades,
            'city' => $city,
        ]);
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $category = ServiceCategory::query()
            ->where('slug', $slug)
            ->with(['parent', 'children' => fn ($children) => $children->orderBy('name')])
            ->firstOrFail();

        // Land and houses for sale are listings, not bookable trades: send visitors to the properties.
        if ($category->isRealEstate()) {
            return redirect()->to($category->publicUrl());
        }

        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && in_array($requestedSort, self::SORTS, true) ? $requestedSort : 'rating';

        // The category itself plus its specialisms.
        $categoryIds = $category->children->pluck('id')->push($category->id)->all();

        $query = PublicSite::profiles()
            ->whereHas('services', fn (Builder $services) => $services->active()->whereIn('category_id', $categoryIds))
            ->addSelect(['reviews_count' => Review::query()
                ->selectRaw('count(*)')
                ->whereColumn('reviews.tradesperson_id', 'tradesperson_profiles.user_id'),
            ])
            ->with([
                'user',
                'services' => fn ($services) => $services->active()->with('category'),
            ]);

        match ($sort) {
            'reviews' => $query->orderByDesc('reviews_count')->orderByDesc('tradesperson_profiles.rating_avg')->orderBy('users.name'),
            'name' => $query->orderBy('users.name'),
            default => $query->orderByDesc('tradesperson_profiles.rating_avg')->orderByDesc('reviews_count')->orderBy('users.name'),
        };

        $pros = $query
            ->orderBy('tradesperson_profiles.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('public.services.show', [
            'category' => $category,
            'pros' => $pros,
            'sort' => $sort,
            'categoryIds' => $categoryIds,
        ]);
    }

    private function searchTerm(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        $term = trim((string) preg_replace('/\s+/u', ' ', $raw));

        return mb_substr($term, 0, self::MAX_SEARCH_LENGTH);
    }
}
