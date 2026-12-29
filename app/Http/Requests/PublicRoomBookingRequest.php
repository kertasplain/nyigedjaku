<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicRoomBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'borrower_name' => is_string($this->borrower_name) ? trim($this->borrower_name) : $this->borrower_name,
            'organization' => is_string($this->organization) ? trim($this->organization) : $this->organization,
            'event_title' => is_string($this->event_title) ? trim($this->event_title) : $this->event_title,
            'phone' => is_string($this->phone) ? trim($this->phone) : $this->phone,
            'start_time' => $this->normalizeTimeInput($this->start_time),
            'end_time' => $this->normalizeTimeInput($this->end_time),
        ]);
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
            'phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'event_title' => ['required', 'string', 'max:255'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'letter' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_id.required' => 'Silakan pilih ruangan atau gedung terlebih dahulu.',
            'room_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'borrower_name.required' => 'Nama pemohon wajib diisi.',
            'organization.required' => 'Instansi atau organisasi wajib diisi.',
            'phone.required' => 'Nomor WhatsApp pemohon wajib diisi.',
            'phone.min' => 'Nomor WhatsApp pemohon minimal 8 karakter.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan angka (contoh: 081234567890).',
            'event_title.required' => 'Nama kegiatan atau acara wajib diisi.',
            'booking_date.required' => 'Tanggal peminjaman wajib diisi.',
            'booking_date.after_or_equal' => 'Tanggal peminjaman minimal hari ini.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM (contoh: 09:00).',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM (contoh: 12:00).',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'letter.required' => 'Surat permohonan peminjaman gedung wajib diunggah.',
            'letter.uploaded' => 'Surat permohonan gagal diunggah. Pastikan ukuran file tidak melebihi 3 MB lalu coba lagi.',
            'letter.mimes' => 'Surat permohonan harus berformat PDF, JPG, JPEG, atau PNG.',
            'letter.max' => 'Ukuran file surat permohonan maksimal 3 MB.',
        ];
    }

    private function normalizeTimeInput(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);
        if (preg_match('/^(\d{2}:\d{2}):\d{2}$/', $trimmed, $matches)) {
            return $matches[1];
        }

        return $trimmed;
    }
}
