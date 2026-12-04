<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Property;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PropertyReviewed extends Mailable
{
    public function __construct(public readonly Property $property)
    {
        $this->locale((string) config('bimyou.default_locale', 'ar'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->property->isPublished()
                ? __('Your property listing is published: :title', ['title' => $this->property->title])
                : __('Your property listing was not approved: :title', ['title' => $this->property->title]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.property-reviewed');
    }
}
