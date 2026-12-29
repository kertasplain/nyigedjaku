<?php

namespace App\Http\Requests\Admin;

use App\Models\BlackoutDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlackoutDateRequest extends FormRequest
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
            'date' => ['required', 'date', 'unique:blackout_dates,date'],
            'reason' => ['required', 'string', 'max:255'],
            'scope' => ['required', Rule::in(BlackoutDate::SCOPES)],
        ];
    }
}
