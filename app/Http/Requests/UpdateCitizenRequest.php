<?php

namespace App\Http\Requests;

use App\Models\CitizenRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCitizenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(CitizenRequest::STATUSES)],
            'note' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['required', 'in:internal,citizen_visible'],
        ];
    }
}
