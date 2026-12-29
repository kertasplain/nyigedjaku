<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'remove_logo' => $this->boolean('remove_logo'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:100'],
            'app_tagline' => ['required', 'string', 'max:150'],
            'institution_full_name' => ['required', 'string', 'max:200'],
            'app_url' => ['required', 'url:http,https', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'operating_hours' => ['nullable', 'string', 'max:200'],
            'hero_badge' => ['nullable', 'string', 'max:150'],
            'hero_title' => ['required', 'string', 'max:200'],
            'hero_description' => ['required', 'string', 'max:600'],
            'calendar_section_title' => ['required', 'string', 'max:150'],
            'calendar_section_subtitle' => ['nullable', 'string', 'max:300'],
            'monitoring_section_title' => ['nullable', 'string', 'max:150'],
            'monitoring_section_subtitle' => ['nullable', 'string', 'max:300'],
            'testimonial_section_title' => ['required', 'string', 'max:150'],
            'testimonial_section_subtitle' => ['nullable', 'string', 'max:300'],
            'faq_section_title' => ['required', 'string', 'max:150'],
            'faq_section_subtitle' => ['nullable', 'string', 'max:300'],
            'footer_note' => ['nullable', 'string', 'max:255'],
            'login_title' => ['required', 'string', 'max:150'],
            'login_subtitle' => ['nullable', 'string', 'max:200'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'remove_logo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_url.url' => 'Alamat URL aplikasi harus berupa URL yang valid (contoh: https://jadwal.dispuspa.go.id).',
            'logo.uploaded' => 'Logo gagal diunggah. Pastikan ukuran file tidak melebihi 3 MB lalu coba lagi.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, JPEG, atau WEBP.',
            'logo.max' => 'Ukuran file logo maksimal 3 MB.',
        ];
    }
}
