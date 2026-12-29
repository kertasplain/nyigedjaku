<?php

namespace App\Http\Requests\Admin;

use App\Models\VisitSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitScheduleRequest extends FormRequest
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
            'institution_name' => ['required', 'string', 'max:255'],
            'pic_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'visit_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'estimated_visitors' => ['required', 'integer', 'min:1', 'max:1000'],
            'purpose' => ['required', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in([VisitSchedule::STATUS_PENDING, VisitSchedule::STATUS_APPROVED])],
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
