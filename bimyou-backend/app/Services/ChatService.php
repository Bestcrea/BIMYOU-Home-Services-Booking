<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\PropertyInquiry;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Person-to-person chat (Messenger style): one conversation per pair of users,
 * independent from any booking. Who may start a conversation is decided here so
 * that clients cannot be spammed by strangers.
 */
class ChatService
{
    /**
     * An active user with an approved professional or agent profile: anybody may write to them.
     */
    public function isPublicPartner(User $user): bool
    {
        if ($user->status !== UserStatus::Active) {
            return false;
        }

        return User::query()->whereKey($user->id)->where(fn (Builder $q) => $q
            ->whereHas('tradespersonProfile', fn (Builder $p) => $p->where('verification_status', VerificationStatus::Approved->value))
            ->orWhereHas('agentProfile', fn (Builder $p) => $p->where('verification_status', VerificationStatus::Approved->value)))
            ->exists();
    }

    /**
     * Users that already did business together (booking or visit/contact request).
     */
    public function hasRelation(User $a, User $b): bool
    {
        $booking = Booking::query()->where(fn (Builder $q) => $q
            ->where(fn (Builder $w) => $w->where('client_id', $a->id)->where('tradesperson_id', $b->id))
            ->orWhere(fn (Builder $w) => $w->where('client_id', $b->id)->where('tradesperson_id', $a->id)))
            ->exists();

        if ($booking) {
            return true;
        }

        return PropertyInquiry::query()->where(fn (Builder $q) => $q
            ->where(fn (Builder $w) => $w->where('user_id', $a->id)->whereHas('property', fn (Builder $p) => $p->where('user_id', $b->id)))
            ->orWhere(fn (Builder $w) => $w->where('user_id', $b->id)->whereHas('property', fn (Builder $p) => $p->where('user_id', $a->id))))
            ->exists();
    }

    public function existing(User $a, User $b): ?Conversation
    {
        [$low, $high] = $this->pair($a, $b);

        return Conversation::query()->where('user_a_id', $low)->where('user_b_id', $high)->first();
    }

    public function canContact(User $from, User $to): bool
    {
        if ($from->id === $to->id || $to->status !== UserStatus::Active) {
            return false;
        }

        return $this->existing($from, $to) !== null
            || $this->isPublicPartner($to)
            || $this->hasRelation($from, $to);
    }

    public function open(User $from, User $to, ?string $contextType = null, ?int $contextId = null): Conversation
    {
        $conversation = $this->existing($from, $to);

        if ($conversation !== null) {
            return $conversation;
        }

        [$low, $high] = $this->pair($from, $to);

        return Conversation::query()->firstOrCreate(
            ['user_a_id' => $low, 'user_b_id' => $high],
            ['context_type' => $contextType, 'context_id' => $contextId],
        );
    }

    public function send(Conversation $conversation, User $sender, ?string $body, ?UploadedFile $attachment = null): ChatMessage
    {
        $path = null;

        if ($attachment !== null) {
            $stored = $attachment->store('chat', Uploads::privateDisk());
            $path = $stored !== false ? $stored : null;
        }

        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => $body !== null && trim($body) !== '' ? trim($body) : null,
            'attachment_path' => $path,
        ]);

        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        $this->notifyRecipient($conversation, $sender, $message);

        return $message;
    }

    /**
     * Marks as read what the other person sent; returns how many messages changed.
     */
    public function markRead(Conversation $conversation, User $reader): int
    {
        $count = $conversation->messages()
            ->where('sender_id', '!=', $reader->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        Notification::query()
            ->where('user_id', $reader->id)
            ->where('type', 'chat.message')
            ->whereNull('read_at')
            ->where('payload->conversation_id', $conversation->id)
            ->update(['read_at' => now()]);

        return $count;
    }

    public function unreadCount(User $user): int
    {
        return ChatMessage::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $user->id)
            ->whereHas('conversation', fn (Builder $q) => $q->for($user))
            ->count();
    }

    /**
     * One in-app/push notification per burst of messages: while the previous
     * one is still unread and recent, it is refreshed instead of duplicated.
     */
    private function notifyRecipient(Conversation $conversation, User $sender, ChatMessage $message): void
    {
        $recipientId = $conversation->otherUserId($sender);
        $preview = $message->body !== null ? Str::limit($message->body, 90) : __('api.chat_attachment');

        $payload = [
            'title' => $sender->name,
            'message' => $preview,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'sender_id' => $sender->id,
        ];

        $existing = Notification::query()
            ->where('user_id', $recipientId)
            ->where('type', 'chat.message')
            ->whereNull('read_at')
            ->where('payload->conversation_id', $conversation->id)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->latest('id')
            ->first();

        if ($existing !== null) {
            $existing->update(['payload' => $payload]);

            return;
        }

        Notification::query()->create([
            'user_id' => $recipientId,
            'type' => 'chat.message',
            'payload' => $payload,
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function pair(User $a, User $b): array
    {
        return $a->id < $b->id ? [$a->id, $b->id] : [$b->id, $a->id];
    }
}
