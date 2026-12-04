<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\PropertyInquiryType;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Message or visit request about a published property. Visitors do not need an
 * account: they leave a name and an e-mail or phone number. A signed-in user's
 * name, e-mail and phone fill the gaps.
 */
class StorePropertyInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->sender();

        if ($user !== null) {
            $this->merge([
                'name' => $this->filled('name') ? $this->input('name') : $user->name,
                'email' => $this->filled('email') ? $this->input('email') : $user->email,
                'phone' => $this->filled('phone') ? $this->input('phone') : $user->phone,
            ]);
        }
    }

    /**
     * The signed-in user, when the request carries a valid token or session (the route is public).
     */
    public function sender(): ?User
    {
        $user = $this->user('sanctum') ?? $this->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(PropertyInquiryType::class)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{6,40}$/'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'preferred_at' => ['nullable', 'date', 'after:now', 'required_if:type,'.PropertyInquiryType::Visit->value],
            // Honeypot: real visitors never see this field.
            'website' => ['nullable', 'max:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('email') && ! $this->filled('phone')) {
                $validator->errors()->add('email', __('Enter an e-mail address or a phone number so the owner can answer you.'));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function inquiryData(): array
    {
        $data = $this->safe()->only(['type', 'name', 'email', 'phone', 'message', 'preferred_at']);
        $data['type'] = $data['type'] ?? PropertyInquiryType::Message->value;

        return $data;
    }
}
