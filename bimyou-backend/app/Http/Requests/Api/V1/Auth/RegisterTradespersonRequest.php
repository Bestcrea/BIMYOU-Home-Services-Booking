<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use App\Enums\PriceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterTradespersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The mobile app (api/*) and the step-by-step website form (register/*)
     * send the same three steps: name, address and city; one primary trade and
     * the years of experience; e-mail, password and its confirmation. The phone
     * number is optional everywhere. Older app versions may still send a list
     * of services, which stays accepted.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $full = $this->is('api/*') || $this->is('register/*');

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
            'bio' => ['nullable', 'string', 'max:2000'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:80'],
            'category_id' => ['required_without:services', 'nullable', 'integer', 'exists:service_categories,id'],
            'services' => ['required_without:category_id', 'nullable', 'array', 'min:1', 'max:20'],
            'services.*.category_id' => [
                'required',
                'integer',
                'distinct',
                'exists:service_categories,id',
            ],
            'services.*.price_type' => ['required', 'string', Rule::enum(PriceType::class)],
            'services.*.base_price' => ['required_unless:services.*.price_type,quote', 'nullable', 'integer', 'min:0'],
            'services.*.description' => ['required', 'string', 'max:2000'],
            'services.*.address' => ['required', 'string', 'max:500'],
            'services.*.city' => ['required', 'string', 'max:120'],
        ];
    }

    public function contactChannel(): string
    {
        return $this->filled('email') ? 'email' : 'phone';
    }
}
