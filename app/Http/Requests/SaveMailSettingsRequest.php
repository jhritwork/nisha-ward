<?php

namespace App\Http\Requests;

use App\Support\OfficeMail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-branding') ?? false;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'smtp_enabled' => ['required', 'boolean'],
            'smtp_host' => ['nullable', 'required_if:smtp_enabled,1', 'string', 'max:255', 'regex:/^[a-zA-Z0-9.-]+$/'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_security' => ['required', Rule::in(['starttls', 'smtps'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => [
                'nullable', 'string', 'max:1000',
                Rule::requiredIf(fn (): bool => $this->boolean('smtp_enabled') && $this->filled('smtp_username') && (! OfficeMail::settings()['has_password'] || $this->boolean('smtp_clear_password'))),
            ],
            'smtp_clear_password' => ['nullable', 'boolean'],
            'smtp_from_address' => ['nullable', 'required_if:smtp_enabled,1', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'required_if:smtp_enabled,1', 'string', 'max:150'],
        ];
    }
}
