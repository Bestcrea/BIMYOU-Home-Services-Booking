<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'sender_id' => $this->sender_id,
            'body' => $this->body,
            'attachment_path' => $this->attachment_path,
            'attachment_url' => $this->attachment_path
                ? route('api.messages.attachment', [$this->booking_id, $this->id])
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
