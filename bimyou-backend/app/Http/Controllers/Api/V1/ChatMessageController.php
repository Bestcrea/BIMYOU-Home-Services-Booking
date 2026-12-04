<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreChatMessageRequest;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Services\ChatService;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Messages of one conversation. The app polls `?after=<last id>` to receive new
 * messages and uses `meta.other_last_read_id` for the "seen" ticks.
 */
class ChatMessageController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        abort_unless($conversation->includes($request->user()), 404);

        $filters = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'before' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $limit = (int) ($filters['limit'] ?? 50);

        if (isset($filters['after'])) {
            $messages = $conversation->messages()->where('id', '>', $filters['after'])->orderBy('id')->limit($limit)->get();
        } else {
            $messages = $conversation->messages()
                ->when(isset($filters['before']), fn ($q) => $q->where('id', '<', $filters['before']))
                ->orderByDesc('id')->limit($limit)->get()->reverse()->values();
        }

        $otherReadId = $conversation->messages()
            ->where('sender_id', $request->user()->id)
            ->whereNotNull('read_at')
            ->max('id');

        return ChatMessageResource::collection($messages)->additional([
            'meta' => ['other_last_read_id' => $otherReadId !== null ? (int) $otherReadId : null],
        ]);
    }

    public function store(StoreChatMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        abort_unless($conversation->includes($me), 404);

        $other = $conversation->userA->id === $me->id ? $conversation->userB : $conversation->userA;
        abort_unless($other->status === \App\Enums\UserStatus::Active, 403, __('api.chat_not_allowed'));

        $message = $this->chat->send(
            $conversation,
            $me,
            $request->input('body'),
            $request->file('attachment'),
        );

        return (new ChatMessageResource($message))->response()->setStatusCode(201);
    }

    /**
     * The reader opened the conversation: everything the other person sent is now read.
     */
    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->includes($request->user()), 404);

        return response()->json(['data' => ['marked' => $this->chat->markRead($conversation, $request->user())]]);
    }

    public function attachment(Request $request, Conversation $conversation, ChatMessage $message): Response
    {
        abort_unless($conversation->includes($request->user()), 404);
        abort_unless($message->conversation_id === $conversation->id && $message->attachment_path !== null, 404);

        return Uploads::privateResponse($message->attachment_path);
    }
}
