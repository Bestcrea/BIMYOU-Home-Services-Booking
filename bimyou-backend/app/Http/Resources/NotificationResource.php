<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'payload' => $this->localizedPayload(),
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Texts stored together with a translation key (title_key, message_key)
     * are rendered in the language of the current request.
     *
     * @return array<string, mixed>|null
     */
    private function localizedPayload(): ?array
    {
        $payload = $this->payload;

        if (! is_array($payload)) {
            return null;
        }

        foreach (['title', 'message'] as $field) {
            $key = $payload[$field.'_key'] ?? null;

            if (is_string($key) && str_starts_with($key, 'api.')) {
                $payload[$field] = __($key);
            }
        }

        return $payload;
    }
}
