<?php

namespace App\Http\Requests\Admin;

use App\Models\RoomBooking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canVerifyBookings() ?? false;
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
            'rejection_reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required_if' => 'Catatan penolakan wajib diisi saat menolak pengajuan.',
        ];
    }
}
