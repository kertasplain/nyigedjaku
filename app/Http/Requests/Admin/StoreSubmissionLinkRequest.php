<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canGenerateSubmissionLinks() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedTypes = $this->user()?->allowedSubmissionLinkTypes() ?? [];

        return [
            'type' => ['required', 'string', Rule::in($allowedTypes)],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'expires_in_hours' => ['required', 'integer', Rule::in([24, 48, 72, 168])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis formulir wajib dipilih.',
            'type.in' => 'Anda tidak memiliki izin untuk membuat link jenis formulir tersebut.',
            'expires_in_hours.in' => 'Pilihan masa berlaku tidak valid.',
        ];
    }
}
