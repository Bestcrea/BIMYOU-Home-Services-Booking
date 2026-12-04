<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\TradespersonSearchResource;
use App\Models\User;
use App\Support\PublicSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The professionals a client has saved as favourites. */
class FavoriteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $client = $this->client($request);

        $profiles = $client->favoriteTradespeople()
            ->with(['tradespersonProfile.user', 'tradespersonProfile.services.category'])
            ->orderBy('favorite_tradespeople.created_at', 'desc')
            ->get()
            ->map(fn (User $u) => $u->tradespersonProfile)
            ->filter()
            ->values();

        return TradespersonSearchResource::collection($profiles);
    }

    public function toggle(Request $request, User $user): JsonResponse
    {
        $client = $this->client($request);

        abort_unless($user->tradespersonProfile !== null, 404);

        $already = $client->favoriteTradespeople()->whereKey($user->id)->exists();

        // A professional who is not publicly visible can only be removed, never added.
        abort_if(! $already && PublicSite::publicProfile($user) === null, 404);

        $client->favoriteTradespeople()->toggle($user->id);

        return response()->json(['is_favorite' => ! $already]);
    }

    private function client(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === UserRole::Client, 403);

        return $user;
    }
}
