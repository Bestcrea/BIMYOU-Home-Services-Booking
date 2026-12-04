<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceListingResource;
use App\Models\ServiceCategory;
use App\Models\TradespersonService;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public catalogue of the services (missions) published by approved professionals.
 * Real estate is a separate sector and never appears here.
 */
class ServiceListingController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'city' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:60'],
            'sort' => ['nullable', 'in:newest,popular,rating,price_asc,price_desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = TradespersonService::query()
            ->active()
            ->whereIn('tradesperson_id', PublicSite::profiles()->select('tradesperson_profiles.id'))
            ->whereHas('category', fn (Builder $c) => $c->where('slug', '!=', ServiceCategory::REAL_ESTATE_SLUG)
                ->where('slug', 'not like', ServiceCategory::REAL_ESTATE_SLUG.'-%'))
            ->with($this->relations());

        if (! empty($data['category_id'])) {
            $category = ServiceCategory::query()->with('children')->find((int) $data['category_id']);

            if ($category !== null) {
                $query->whereIn('category_id', $category->children->pluck('id')->push($category->id)->all());
            }
        }

        $city = (string) ($data['city'] ?? '');

        if ($city !== '' && in_array($city, PublicSite::cities(), true)) {
            $query->where(function (Builder $w) use ($city): void {
                $w->where('city', $city)->orWhere(function (Builder $x) use ($city): void {
                    $x->where(fn (Builder $n) => $n->whereNull('city')->orWhere('city', ''))
                        ->whereHas('tradesperson', fn (Builder $p) => $p->where('city', $city));
                });
            });
        }

        $term = trim((string) ($data['q'] ?? ''));

        if ($term !== '') {
            $like = PublicSite::likeContains($term);
            $query->where(function (Builder $w) use ($like): void {
                $w->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('category', fn (Builder $c) => $c->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
            });
        }

        $profileColumn = fn (string $column) => \App\Models\TradespersonProfile::query()
            ->select($column)->whereColumn('tradesperson_profiles.id', 'tradesperson_services.tradesperson_id');

        match ($data['sort'] ?? 'newest') {
            'popular' => $query->orderByDesc($profileColumn('jobs_completed'))->orderByDesc('id'),
            'rating' => $query->orderByDesc($profileColumn('rating_avg'))->orderByDesc('id'),
            'price_asc' => $query->orderBy('base_price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('base_price')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        return ServiceListingResource::collection($query->paginate((int) ($data['per_page'] ?? self::PER_PAGE))->withQueryString());
    }

    /**
     * One published service, with its photos, full description and contact.
     */
    public function show(int $service): ServiceListingResource
    {
        $listing = TradespersonService::query()
            ->active()
            ->whereIn('tradesperson_id', PublicSite::profiles()->select('tradesperson_profiles.id'))
            ->with($this->relations())
            ->findOrFail($service);

        return new ServiceListingResource($listing);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function relations(): array
    {
        return [
            'category',
            'images',
            'tradesperson.user' => fn ($q) => $q->withCount('receivedReviews'),
            'tradesperson.portfolioImages',
        ];
    }
}
