<?php

namespace App\Http\Requests;

use App\Models\Setting;
use App\Support\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBrandingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-branding') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $color = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || preg_match('/^#[0-9a-fA-F]{6}$/', $value) !== 1) {
                $fail(__('Use a six-digit hex colour, for example #C64F00.'));
            } elseif (in_array($attribute, ['primary_color', 'secondary_color'], true) && Brand::contrast($value, '#FFFFFF') < 3) {
                $fail(__('Choose a darker colour with at least 3:1 contrast against white. Button text is adjusted automatically.'));
            }
        };

        return [
            'site_title' => ['required', 'string', 'max:100'],
            'party_name' => ['nullable', 'required_if:show_party,1', 'string', 'max:150'],
            'party_abbreviation' => ['nullable', 'string', 'max:20'],
            'show_party' => ['required', 'boolean'],
            'primary_color' => ['required', 'string', $color],
            'secondary_color' => ['required', 'string', $color],
            'accent_color' => ['required', 'string', $color],
            'timezone' => ['required', 'timezone'],
            'party_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp', 'max:2048'],
            'site_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'extensions:png', 'max:512'],
            'remove_party_logo' => ['nullable', 'boolean'],
            'remove_site_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'leadership_banner' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp', 'max:5120'],
            'leadership_banner_alt' => [
                Rule::requiredIf(fn (): bool => $this->hasFile('leadership_banner')
                    || ($this->exists('leadership_banner_alt') && ! $this->boolean('remove_leadership_banner') && Setting::branding()['leadership_banner'] !== null)),
                'nullable', 'string', 'max:255',
            ],
            'remove_leadership_banner' => ['nullable', 'boolean'],
        ];
    }
}
