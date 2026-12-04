<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Inbox of the Messenger-style chat: list, search, open a conversation with
 * somebody, unread counter.
 */
class ConversationController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:60']]);
        $me = $request->user();

        $query = Conversation::query()
            ->for($me)
            ->whereNotNull('last_message_at')
            ->with(['userA.agentProfile', 'userA.tradespersonProfile', 'userB.agentProfile', 'userB.tradespersonProfile', 'lastMessage'])
            ->withCount(['messages as unread_count' => fn (Builder $q) => $q->whereNull('read_at')->where('sender_id', '!=', $me->id)])
            ->when(! empty($filters['q']), function (Builder $q) use ($filters, $me): void {
                $like = PublicSite::likeContains($filters['q']);
                $name = fn (Builder $u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$like]);
                $q->where(fn (Builder $w) => $w
                    ->where(fn (Builder $s) => $s->where('user_a_id', $me->id)->whereHas('userB', $name))
                    ->orWhere(fn (Builder $s) => $s->where('user_b_id', $me->id)->whereHas('userA', $name)));
            })
            ->orderByDesc('last_message_at');

        return ConversationResource::collection($query->paginate(30)->withQueryString());
    }

    /**
     * Opens (or reuses) the conversation with another person.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'context_type' => ['nullable', 'in:service,property,booking'],
            'context_id' => ['nullable', 'integer'],
        ]);

        $me = $request->user();
        $other = User::query()->findOrFail($data['user_id']);

        abort_unless($this->chat->canContact($me, $other), 403, __('api.chat_not_allowed'));

        $existing = $this->chat->existing($me, $other);
        $conversation = $existing ?? $this->chat->open($me, $other, $data['context_type'] ?? null, $data['context_id'] ?? null);
        $conversation->load(['userA.agentProfile', 'userA.tradespersonProfile', 'userB.agentProfile', 'userB.tradespersonProfile', 'lastMessage']);
        $conversation->unread_count = $conversation->messages()->whereNull('read_at')->where('sender_id', '!=', $me->id)->count();

        return (new ConversationResource($conversation))
            ->response()
            ->setStatusCode($existing ? 200 : 201);
    }

    public function show(Request $request, Conversation $conversation): ConversationResource
    {
        $me = $request->user();
        abort_unless($conversation->includes($me), 404);

        $conversation->load(['userA.agentProfile', 'userA.tradespersonProfile', 'userB.agentProfile', 'userB.tradespersonProfile', 'lastMessage']);
        $conversation->unread_count = $conversation->messages()->whereNull('read_at')->where('sender_id', '!=', $me->id)->count();

        return new ConversationResource($conversation);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unread_count' => $this->chat->unreadCount($request->user())]]);
    }
}
