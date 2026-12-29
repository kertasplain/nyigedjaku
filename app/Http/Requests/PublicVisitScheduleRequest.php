<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicVisitScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'institution_name' => is_string($this->institution_name) ? trim($this->institution_name) : $this->institution_name,
            'pic_name' => is_string($this->pic_name) ? trim($this->pic_name) : $this->pic_name,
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
            'institution_name' => ['required', 'string', 'max:255'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'estimated_visitors' => ['required', 'integer', 'min:1', 'max:1000'],
            'purpose' => ['required', 'string', 'max:1000'],
            'letter' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'institution_name.required' => 'Nama sekolah, instansi, atau komunitas wajib diisi.',
            'pic_name.required' => 'Nama PIC wajib diisi.',
            'phone.required' => 'Nomor WhatsApp PIC wajib diisi.',
            'phone.min' => 'Nomor WhatsApp PIC minimal 8 karakter.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan angka (contoh: 081234567890).',
            'visit_date.required' => 'Tanggal kunjungan wajib diisi.',
            'visit_date.after_or_equal' => 'Tanggal kunjungan minimal hari ini.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM (contoh: 09:00).',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM (contoh: 11:00).',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'estimated_visitors.required' => 'Estimasi jumlah peserta wajib diisi.',
            'estimated_visitors.min' => 'Estimasi jumlah peserta minimal 1 orang.',
            'purpose.required' => 'Tujuan atau keperluan kunjungan wajib diisi.',
            'letter.required' => 'Surat permohonan kunjungan wajib diunggah.',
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
