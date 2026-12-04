<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\PriceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTradespersonServiceRequest extends FormRequest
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
            'category_id' => [
                'sometimes',
                'integer',
                'exists:service_categories,id',
                Rule::unique('tradesperson_services', 'category_id')
                    ->where('tradesperson_id', $this->user()?->tradespersonProfile?->id)
                    ->ignore($this->route('service')),
            ],
            'title' => ['nullable', 'string', 'max:120'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
            'price_type' => ['sometimes', 'string', Rule::enum(PriceType::class)],
            'base_price' => ['sometimes', 'integer', 'min:0'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{6,40}$/'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{6,40}$/'],
            'availability' => ['sometimes', 'nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ];
    }
}
