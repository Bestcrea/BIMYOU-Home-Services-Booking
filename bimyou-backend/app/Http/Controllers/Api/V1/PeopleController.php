<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ChatPersonResource;
use App\Models\Conversation;
use App\Models\User;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * "Search people" of the chat: approved professionals and agents plus the
 * people the user already talked to.
 */
class PeopleController extends Controller
{
    public function search(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:60']]);
        $me = $request->user();
        $like = PublicSite::likeContains($data['q']);

        $partnerIds = Conversation::query()->for($me)->get()
            ->map(fn (Conversation $c) => $c->otherUserId($me))->all();

        $people = User::query()
            ->where('status', UserStatus::Active->value)
            ->whereKeyNot($me->id)
            ->whereRaw("name LIKE ? ESCAPE '!'", [$like])
            ->where(fn (Builder $q) => $q
                ->whereIn('id', $partnerIds)
                ->orWhereHas('tradespersonProfile', fn (Builder $p) => $p->where('verification_status', VerificationStatus::Approved->value))
                ->orWhereHas('agentProfile', fn (Builder $p) => $p->where('verification_status', VerificationStatus::Approved->value)))
            ->with(['agentProfile', 'tradespersonProfile'])
            ->orderBy('name')
            ->limit(20)
            ->get();

        return ChatPersonResource::collection($people);
    }
}
