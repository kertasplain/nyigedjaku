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

    protected function prepareForValidation(): void
    {
        $allowedTypes = $this->user()?->allowedSubmissionLinkTypes() ?? [];

        if (! filled($this->input('type')) && $allowedTypes !== []) {
            $this->merge([
                'type' => $allowedTypes[0],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedTypes = $this->user()?->allowedSubmissionLinkTypes() ?? [];

        return [
            'type' => ['nullable', 'string', Rule::in($allowedTypes)],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'expires_in_hours' => ['required', 'integer', Rule::in([24, 48, 72, 168])],
            'notes' => ['nullable', 'string', 'max:500'],
            'send_via_gowa' => ['nullable', 'boolean'],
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
