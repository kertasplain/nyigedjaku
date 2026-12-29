<?php

namespace App\Http\Requests\Admin;

use App\Models\RoomBooking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('kasubbag_umpeg') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                RoomBooking::STATUS_APPROVED,
                RoomBooking::STATUS_REJECTED,
                RoomBooking::STATUS_CANCELLED,
            ])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
