<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required_without:phone', 'nullable', 'email'],
            'phone' => ['required_without:email', 'nullable', 'string'],
            // Older app versions send the e-mailed code as `token`; the
            // three-step flow sends the `reset_token` obtained from
            // POST auth/password/verify, plus the password confirmation.
            'token' => ['required_without:reset_token', 'nullable', 'string'],
            'reset_token' => ['required_without:token', 'nullable', 'string'],
            'password' => ['required', 'string', Password::min(8)],
            'password_confirmation' => ['required_with:reset_token', 'nullable', 'same:password'],
        ];
    }

    /**
     * The one-time proof of identity: the reset token when given, else the code.
     */
    public function proof(): string
    {
        return (string) ($this->input('reset_token') ?: $this->input('token'));
    }

    public function identifier(): string
    {
        return (string) ($this->input('email') ?: $this->input('phone'));
    }
}
