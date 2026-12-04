<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AgentCardResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public directory of the real-estate agents (approved and active only).
 */
class AgentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'city' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:60'],
        ]);

        $query = $this->visible()
            ->when(! empty($filters['city']), fn (Builder $q) => $q->whereHas('agentProfile', fn (Builder $p) => $p->whereRaw('LOWER(city) = ?', [mb_strtolower($filters['city'])])))
            ->when(! empty($filters['q']), function (Builder $q) use ($filters): void {
                $like = \App\Support\PublicSite::likeContains($filters['q']);
                $q->where(fn (Builder $w) => $w->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('agentProfile', fn (Builder $p) => $p->whereRaw("agency_name LIKE ? ESCAPE '!'", [$like])));
            })
            ->with('agentProfile')
            ->withCount('publishedProperties')
            ->orderByDesc('published_properties_count')
            ->orderBy('name');

        return AgentCardResource::collection($query->paginate(20)->withQueryString());
    }

    public function show(int $user): AgentCardResource
    {
        $agent = $this->visible()
            ->with('agentProfile')
            ->withCount('publishedProperties')
            ->findOrFail($user);

        return new AgentCardResource($agent);
    }

    /**
     * @return Builder<User>
     */
    public function visible(): Builder
    {
        return User::query()
            ->where('status', UserStatus::Active->value)
            ->whereHas('agentProfile', fn (Builder $p) => $p->where('verification_status', VerificationStatus::Approved->value));
    }
}
