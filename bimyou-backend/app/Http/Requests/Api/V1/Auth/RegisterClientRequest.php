<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The mobile app (api/*) collects every contact detail; the step-by-step
     * website form (register/*) collects the e-mail, address, city, password
     * confirmation and consent, but no phone number.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fromApp = $this->is('api/*');
        $full = $fromApp || $this->is('register/*');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf($full),
                'required_without:phone',
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'phone' => [
                Rule::requiredIf($fromApp),
                'required_without:email',
                'nullable',
                'string',
                'max:32',
                'unique:users,phone',
            ],
            'address' => [Rule::requiredIf($full), 'nullable', 'string', 'max:500'],
            'city' => [Rule::requiredIf($full), 'nullable', 'string', 'max:120'],
            'password' => ['required', 'string', Password::min(8)],
            'password_confirmation' => [Rule::requiredIf($full), 'nullable', 'same:password'],
            // The mobile app and the website form must send an explicit
            // acceptance of the privacy policy and terms.
            'privacy_consent' => [Rule::requiredIf($full), 'nullable', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'privacy_consent.required' => __('api.privacy_consent_required'),
            'privacy_consent.accepted' => __('api.privacy_consent_required'),
        ];
    }

    /**
     * The moment the person accepted the privacy policy, set by the server
     * (never taken from the client) and only when consent was given.
     */
    public function privacyConsentAt(): ?\Illuminate\Support\Carbon
    {
        return $this->boolean('privacy_consent') ? now() : null;
    }

    public function contactChannel(): string
    {
        return $this->filled('email') ? 'email' : 'phone';
    }
}
