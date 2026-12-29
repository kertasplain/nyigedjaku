<?php

namespace App\Http\Requests\Admin;

use App\Models\RoomBooking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'borrower_name' => ['required', 'string', 'max:255'],
            'organization' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'event_title' => ['required', 'string', 'max:255'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['nullable', Rule::in([RoomBooking::STATUS_PENDING, RoomBooking::STATUS_APPROVED])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'letter' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'letter.uploaded' => 'Surat permohonan gagal diunggah. Pastikan ukuran file tidak melebihi 3 MB lalu coba lagi.',
            'letter.mimes' => 'Surat permohonan harus berformat PDF, JPG, JPEG, atau PNG.',
            'letter.max' => 'Ukuran file surat permohonan maksimal 3 MB.',
        ];
    }
}
