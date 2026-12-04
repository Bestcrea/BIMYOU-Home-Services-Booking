<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Support\Faq;
use App\Support\PublicSite;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = ServiceCategory::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('name')
            ->get();

        $propertyCounts = Property::query()->published()->selectRaw('city, count(*) as total')->groupBy('city')->pluck('total', 'city');
        $regions = PublicSite::cityRegions();
        $cityCards = collect(PublicSite::cities())->map(fn (string $city): array => [
            'name' => $city,
            'region' => $regions[$city] ?? '',
            'properties' => (int) ($propertyCounts[$city] ?? 0),
        ])->all();

        $faqGroups = Faq::groups();

        return view('public.home', [
            'categories' => $categories,
            'cities' => PublicSite::cities(),
            'cityCards' => $cityCards,
            'stats' => $this->stats($categories),
            'faqItems' => Faq::featured(),
            'faqTotal' => collect($faqGroups)->sum(fn (array $group): int => count($group['items'])),
            'plans' => Plan::query()->active()->ordered()->get(),
            'properties' => Property::query()->published()->with('images')->orderByDesc('is_featured')->orderByDesc('published_at')->limit(6)->get(),
        ]);
    }

    /**
     * Live platform figures for the home page. Counts that are zero are left out
     * so that the page never shows an empty or invented number.
     *
     * @param  \Illuminate\Support\Collection<int, ServiceCategory>  $categories
     * @return list<array{value: int, label: string}>
     */
    private function stats($categories): array
    {
        $figures = [
            [PublicSite::profiles()->count(), __('Approved professionals')],
            [$categories->count(), __('Service categories')],
            [count(PublicSite::cities()), __('Cities covered')],
            [Property::query()->published()->count(), __('Properties online')],
        ];

        return collect($figures)
            ->filter(fn (array $figure): bool => $figure[0] > 0)
            ->map(fn (array $figure): array => ['value' => (int) $figure[0], 'label' => $figure[1]])
            ->values()
            ->all();
    }
}
