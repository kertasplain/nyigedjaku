<?php

namespace App\Http\Requests\Pencatatan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordVisitAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['superadmin', 'petugas_lapangan']) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', Rule::in(['check_in', 'check_out', 'update_notes'])],
            'actual_visitors' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'security_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
