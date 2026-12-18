<?php

namespace App\Http\Requests;

use App\Models\MemberProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:150'],
            'ward_number' => ['nullable', 'string', 'max:50'],
            'locality' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:150'],
            'district' => ['nullable', 'string', 'max:150'],
            'state' => ['nullable', 'string', 'max:150'],
            'short_intro' => ['nullable', 'string', 'max:600'],
            'biography' => ['nullable', 'string', 'max:30000'],
            'responsibilities' => ['nullable', 'string', 'max:10000'],
            'phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'whatsapp' => ['nullable', 'regex:/^\+?[1-9][0-9]{7,14}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'office_address' => ['nullable', 'string', 'max:1000'],
            'office_hours' => ['nullable', 'string', 'max:255'],
            'location_url' => ['nullable', 'url:http,https', 'max:2048'],
            'social_links' => ['nullable', 'array', 'max:5'],
            'social_links.*' => ['nullable', 'url:http,https', 'max:2048'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'banner_alt' => [
                Rule::requiredIf(fn (): bool => $this->hasFile('banner') || (! $this->boolean('remove_banner') && MemberProfile::whereNotNull('banner_image')->exists())),
                'nullable', 'string', 'max:255',
            ],
            'remove_banner' => ['nullable', 'boolean'],
        ];
    }
}
