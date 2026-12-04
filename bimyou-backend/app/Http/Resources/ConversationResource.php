<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Conversation
 */
class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $me = $request->user();
        $other = $this->user_a_id === $me?->id ? $this->userB : $this->userA;
        $last = $this->lastMessage;

        return [
            'id' => $this->id,
            'person' => $other ? new ChatPersonResource($other) : null,
            'last_message' => $last ? [
                'id' => $last->id,
                'body' => $last->body,
                'has_attachment' => $last->attachment_path !== null,
                'is_mine' => $last->sender_id === $me?->id,
                'created_at' => $last->created_at?->toIso8601String(),
            ] : null,
            'unread_count' => (int) ($this->unread_count ?? 0),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
