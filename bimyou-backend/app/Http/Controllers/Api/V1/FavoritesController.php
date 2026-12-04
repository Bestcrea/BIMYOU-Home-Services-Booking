<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\AgentCardResource;
use App\Http\Resources\PropertyResource;
use App\Http\Resources\ServiceListingResource;
use App\Http\Resources\TradespersonSearchResource;
use App\Models\Favorite;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Models\TradespersonService;
use App\Models\User;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * One list of favourites for the client: services, professionals, property
 * listings and real-estate agents, saved on the account and shared between the
 * phone and the website.
 */
class FavoritesController extends Controller
{
    private const LIMIT = 100;

    public function index(Request $request): JsonResponse
    {
        $user = $this->client($request);

        $ids = $this->idsByType($user);

        $services = TradespersonService::query()
            ->active()
            ->whereIn('id', $ids[Favorite::SERVICE])
            ->whereIn('tradesperson_id', PublicSite::profiles()->select('tradesperson_profiles.id'))
            ->with(['category', 'tradesperson.user', 'tradesperson.portfolioImages'])
            ->limit(self::LIMIT)->get();

        $properties = Property::query()
            ->published()
            ->whereIn('id', $ids[Favorite::PROPERTY])
            ->with(['images', 'owner:id,name,phone,avatar_path,role', 'owner.agentProfile'])
            ->limit(self::LIMIT)->get();

        $agents = app(AgentController::class)->visible()
            ->whereIn('id', $ids[Favorite::AGENT])
            ->with('agentProfile')->withCount('publishedProperties')
            ->limit(self::LIMIT)->get();

        $professionals = $user->favoriteTradespeople()
            ->with(['tradespersonProfile.user', 'tradespersonProfile.services.category'])
            ->get()
            ->map(fn (User $u) => $u->tradespersonProfile)
            ->filter()->values();

        return response()->json(['data' => [
            'services' => ServiceListingResource::collection($services)->resolve($request),
            'properties' => PropertyResource::collection($properties)->resolve($request),
            'professionals' => TradespersonSearchResource::collection($professionals)->resolve($request),
            'agents' => AgentCardResource::collection($agents)->resolve($request),
        ]]);
    }

    /**
     * Only the ids, to paint the hearts on the cards without loading the lists.
     */
    public function ids(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->idsByType($this->client($request))]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $user = $this->client($request);

        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(Favorite::TYPES)],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        $type = $data['type'];
        $id = (int) $data['id'];

        if ($type === Favorite::PROFESSIONAL) {
            $target = User::query()->whereHas('tradespersonProfile')->find($id);
            abort_if($target === null, 404);

            $already = $user->favoriteTradespeople()->whereKey($id)->exists();
            abort_if(! $already && PublicSite::publicProfile($target) === null, 404);
            $user->favoriteTradespeople()->toggle($id);

            return response()->json(['is_favorite' => ! $already]);
        }

        $existing = Favorite::query()->where(['user_id' => $user->id, 'type' => $type, 'target_id' => $id])->first();

        if ($existing !== null) {
            $existing->delete();

            return response()->json(['is_favorite' => false]);
        }

        // Only things clients can actually see can be added.
        abort_unless($this->isVisible($type, $id), 404);

        Favorite::query()->create(['user_id' => $user->id, 'type' => $type, 'target_id' => $id]);

        return response()->json(['is_favorite' => true]);
    }

    private function isVisible(string $type, int $id): bool
    {
        return match ($type) {
            Favorite::SERVICE => TradespersonService::query()->active()
                ->whereIn('tradesperson_id', PublicSite::profiles()->select('tradesperson_profiles.id'))
                ->whereHas('category', fn (Builder $c) => $c->where('slug', '!=', ServiceCategory::REAL_ESTATE_SLUG))
                ->whereKey($id)->exists(),
            Favorite::PROPERTY => Property::query()->published()->whereKey($id)->exists(),
            Favorite::AGENT => app(AgentController::class)->visible()->whereKey($id)->exists(),
            default => false,
        };
    }

    /**
     * @return array<string, list<int>>
     */
    private function idsByType(User $user): array
    {
        $rows = $user->favorites()->orderByDesc('id')->get(['type', 'target_id']);

        $out = [];

        foreach ([Favorite::SERVICE, Favorite::PROPERTY, Favorite::AGENT] as $type) {
            $out[$type] = $rows->where('type', $type)->pluck('target_id')->map(fn ($v) => (int) $v)->values()->all();
        }

        $out[Favorite::PROFESSIONAL] = $user->favoriteTradespeople()->pluck('users.id')->map(fn ($v) => (int) $v)->all();

        return $out;
    }

    private function client(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === UserRole::Client, 403);

        return $user;
    }
}
