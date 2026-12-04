<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\TradespersonProfile;
use App\Support\Haversine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TradespersonDiscoveryService
{
    /**
     * @return Collection<int, TradespersonProfile>
     */
    public function search(
        ?int $categoryId,
        ?float $lat,
        ?float $lng,
        ?float $radiusKm,
    ): Collection {
        $query = TradespersonProfile::query()
            ->with(['user', 'services' => fn ($services) => $services->active()->with('category')])
            ->where('verification_status', VerificationStatus::Approved)
            ->whereNotNull('lat')
            ->whereNotNull('lng');

        if ($categoryId !== null) {
            $query->whereHas(
                'services',
                fn (Builder $services) => $services->active()->where('category_id', $categoryId),
            );
        }

        if ($lat !== null && $lng !== null) {
            Haversine::registerSqliteFunctions(DB::connection());

            $distanceSql = Haversine::sql('tradesperson_profiles.lat', 'tradesperson_profiles.lng');
            $bindings = Haversine::bindings($lat, $lng);

            $query->select('tradesperson_profiles.*')
                ->selectRaw($distanceSql.' as distance_km', $bindings)
                ->whereRaw($distanceSql.' <= tradesperson_profiles.service_radius_km', $bindings);

            if ($radiusKm !== null) {
                $query->whereRaw($distanceSql.' <= ?', [...$bindings, $radiusKm]);
            }

            $query->orderBy('distance_km')->orderByDesc('rating_avg');
        } else {
            $query->orderByDesc('rating_avg');
        }

        return $query->get();
    }

    /**
     * @return Collection<int, TradespersonProfile>
     */
    public function nearbyApprovedInCategory(int $categoryId, float $lat, float $lng): Collection
    {
        return $this->search($categoryId, $lat, $lng, null);
    }
}
