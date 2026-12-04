<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientProfileRequest extends FormRequest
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
            'default_address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'default_city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'default_lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'default_lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
