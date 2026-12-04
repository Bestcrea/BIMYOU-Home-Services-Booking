<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\PropertyInquiryReceived;
use App\Mail\PropertyReviewed;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyInquiry;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * In-app notifications (the apps' inbox and push) and e-mails for the real-estate module.
 * A mail transport problem must never fail the request that triggered it.
 */
class PropertyNotificationService
{
    public function inquiryReceived(PropertyInquiry $inquiry): void
    {
        $property = $inquiry->property;
        $property->loadMissing('owner');

        Notification::query()->create([
            'user_id' => $property->user_id,
            'type' => 'property.inquiry',
            'payload' => [
                'title' => __('api.property_inquiry_title'),
                'title_key' => 'api.property_inquiry_title',
                'message' => __('api.property_inquiry_message', ['name' => $inquiry->name, 'title' => $property->title]),
                'property_id' => $property->id,
                'inquiry_id' => $inquiry->id,
                'inquiry_type' => $inquiry->type->value,
            ],
        ]);

        $this->mail($property, new PropertyInquiryReceived($inquiry, $property));
    }

    /**
     * Tells the client that the agent accepted or declined the visit request.
     */
    public function visitAnswered(PropertyInquiry $inquiry): void
    {
        if ($inquiry->user_id === null) {
            return;
        }

        $accepted = $inquiry->status === \App\Enums\PropertyInquiryStatus::Accepted;
        $inquiry->loadMissing('property');

        Notification::query()->create([
            'user_id' => $inquiry->user_id,
            'type' => $accepted ? 'property.visit_accepted' : 'property.visit_declined',
            'payload' => [
                'title' => __('api.property_visit_title'),
                'title_key' => 'api.property_visit_title',
                'message' => __($accepted ? 'api.property_visit_accepted' : 'api.property_visit_declined', ['title' => $inquiry->property?->title]),
                'message_key' => $accepted ? 'api.property_visit_accepted' : 'api.property_visit_declined',
                'property_id' => $inquiry->property_id,
                'inquiry_id' => $inquiry->id,
                'status' => $inquiry->status->value,
            ],
        ]);
    }

    /**
     * The admin team approved or rejected a listing. The reason is free text written by staff.
     */
    public function reviewed(Property $property): void
    {
        $approved = $property->isPublished();
        $reason = $property->rejection_reason;

        $payload = [
            'title' => __('api.property_review_title'),
            'title_key' => 'api.property_review_title',
            'message' => $approved ? __('api.property_approved') : ($reason ?: __('api.property_rejected')),
            'property_id' => $property->id,
            'status' => $property->status->value,
        ];

        if ($approved) {
            $payload['message_key'] = 'api.property_approved';
        } elseif ($reason === null || $reason === '') {
            $payload['message_key'] = 'api.property_rejected';
        }

        Notification::query()->create([
            'user_id' => $property->user_id,
            'type' => $approved ? 'property.approved' : 'property.rejected',
            'payload' => $payload,
        ]);

        $property->loadMissing('owner');
        $this->mail($property, new PropertyReviewed($property));
    }

    private function mail(Property $property, object $mailable): void
    {
        $email = $property->owner?->email;

        if ($email === null || $email === '') {
            return;
        }

        try {
            Mail::to($email)->send($mailable);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
