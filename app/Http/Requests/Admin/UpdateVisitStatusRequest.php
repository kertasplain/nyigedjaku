<?php

namespace App\Http\Requests\Admin;

use App\Models\VisitSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('kabid_perpustakaan') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                VisitSchedule::STATUS_APPROVED,
                VisitSchedule::STATUS_REJECTED,
                VisitSchedule::STATUS_CANCELLED,
            ])],
        ];
    }
}
