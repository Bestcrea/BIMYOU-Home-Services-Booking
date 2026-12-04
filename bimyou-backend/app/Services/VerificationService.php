<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\VerificationStatus;
use App\Models\Notification;
use App\Models\TradespersonProfile;

class VerificationService
{
    public function approve(TradespersonProfile $profile): TradespersonProfile
    {
        $profile->forceFill(['verification_status' => VerificationStatus::Approved])->save();

        $profile->documents()
            ->where('status', DocumentStatus::Pending)
            ->update(['status' => DocumentStatus::Approved]);

        $this->notify($profile, 'verification.approved', 'api.verification_approved');

        return $profile->fresh(['user', 'documents']);
    }

    public function reject(TradespersonProfile $profile, ?string $reason = null): TradespersonProfile
    {
        $profile->forceFill(['verification_status' => VerificationStatus::Rejected])->save();

        $profile->documents()
            ->where('status', DocumentStatus::Pending)
            ->update(['status' => DocumentStatus::Rejected]);

        $this->notify($profile, 'verification.rejected', 'api.verification_rejected', $reason);

        return $profile->fresh(['user', 'documents']);
    }

    /**
     * Staff trigger these from the (English) admin panel and the recipient's
     * language is not stored, so title and message are saved in the current
     * language together with their translation keys; NotificationResource
     * re-renders them in the language of whoever reads the notification. A
     * free-text rejection reason written by staff is kept as written.
     */
    private function notify(TradespersonProfile $profile, string $type, string $messageKey, ?string $customMessage = null): void
    {
        $payload = [
            'title' => __('api.verification_update_title'),
            'message' => $customMessage ?? __($messageKey),
            'tradesperson_profile_id' => $profile->id,
            'title_key' => 'api.verification_update_title',
        ];

        if ($customMessage === null) {
            $payload['message_key'] = $messageKey;
        }

        Notification::query()->create([
            'user_id' => $profile->user_id,
            'type' => $type,
            'payload' => $payload,
        ]);
    }
}
