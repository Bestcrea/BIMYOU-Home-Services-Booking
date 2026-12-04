<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Property;
use App\Models\PropertyInquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PropertyInquiryReceived extends Mailable
{
    public function __construct(
        public readonly PropertyInquiry $inquiry,
        public readonly Property $property,
    ) {
        $this->locale((string) config('bimyou.default_locale', 'ar'));
    }

    public function envelope(): Envelope
    {
        $replyTo = $this->inquiry->email !== null && $this->inquiry->email !== ''
            ? [new Address($this->inquiry->email, $this->inquiry->name)]
            : [];

        return new Envelope(
            subject: __('New inquiry about your property: :title', ['title' => $this->property->title]),
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.property-inquiry');
    }
}
