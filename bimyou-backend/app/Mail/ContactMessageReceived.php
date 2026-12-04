<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the support mailbox when someone uses the contact form.
 */
class ContactMessageReceived extends Mailable
{
    public function __construct(public readonly ContactMessage $contact)
    {
        $this->locale((string) config('bimyou.default_locale', 'ar'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contact->email, $this->contact->name)],
            subject: __('New contact message: :subject', [
                'subject' => $this->contact->subject ?: __('No subject'),
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message');
    }
}
