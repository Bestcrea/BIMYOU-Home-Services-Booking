<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreContactMessageRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

/**
 * Receives the public contact form: stored for the admin inbox and e-mailed to support.
 */
class ContactController extends Controller
{
    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $contact = ContactMessage::query()->create($request->contactData() + [
            'locale' => app()->getLocale(),
        ]);

        $support = (string) (config('bimyou.admin_email') ?: config('bimyou.support_email'));

        if ($support !== '') {
            try {
                Mail::to($support)->send(new ContactMessageReceived($contact));
            } catch (\Throwable $e) {
                // The message is safely stored; a mail problem must not lose it or show an error.
                report($e);
            }
        }

        return redirect()
            ->to(route('contact').'#contact-form')
            ->with('status', 'Thank you! Your message has been sent. We will get back to you soon.');
    }
}
