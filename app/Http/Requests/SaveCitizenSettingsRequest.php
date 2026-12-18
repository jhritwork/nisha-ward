<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCitizenSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-branding') ?? false;
    }

    public function rules(): array
    {
        return [
            'intake_enabled' => ['required', 'boolean'],
            'privacy_approved' => ['required', 'boolean', 'accepted_if:intake_enabled,1'],
            'privacy_contact' => ['nullable', 'required_if:intake_enabled,1', 'email', 'max:255'],
            'privacy_version' => ['nullable', 'required_if:intake_enabled,1', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($this->boolean('intake_enabled') && is_string($value) && str_starts_with(strtolower($value), 'draft')) {
                    $fail(__('Use an approved notice version, not a draft.'));
                }
            }],
            'retention_days' => ['nullable', 'required_if:intake_enabled,1', 'integer', 'min:1', 'max:36500'],
            'backup_retention_days' => ['nullable', 'required_if:intake_enabled,1', 'integer', 'min:1', 'max:36500'],
            'deletion_responsible' => ['nullable', 'required_if:intake_enabled,1', 'string', 'max:255'],
            'notification_email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
