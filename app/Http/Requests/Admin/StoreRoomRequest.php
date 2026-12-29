<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->facilities_text)) {
            $items = array_values(array_filter(array_map('trim', explode(',', $this->facilities_text))));
            $this->merge(['facilities' => $items]);
        }

        $this->merge([
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.uploaded' => 'Gambar ruangan gagal diunggah. Pastikan ukuran file tidak melebihi 3 MB lalu coba lagi.',
            'image.mimes' => 'Gambar ruangan harus berformat PNG, JPG, JPEG, atau WEBP.',
            'image.max' => 'Ukuran file gambar ruangan maksimal 3 MB.',
        ];
    }
}
