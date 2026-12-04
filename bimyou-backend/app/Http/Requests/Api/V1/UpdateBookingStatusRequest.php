<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::enum(BookingStatus::class)],
        ];
    }

    public function status(): BookingStatus
    {
        return BookingStatus::from($this->string('status')->toString());
    }
}
