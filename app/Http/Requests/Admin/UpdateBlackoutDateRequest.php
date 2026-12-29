<?php

namespace App\Http\Requests\Admin;

use App\Models\BlackoutDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlackoutDateRequest extends FormRequest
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
        $blackoutId = $this->route('blackout_date')?->id ?? $this->route('blackout_date');

        return [
            'date' => ['required', 'date', Rule::unique('blackout_dates', 'date')->ignore($blackoutId)],
            'reason' => ['required', 'string', 'max:255'],
            'scope' => ['required', Rule::in(BlackoutDate::SCOPES)],
        ];
    }
}
