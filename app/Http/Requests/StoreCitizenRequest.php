<?php

namespace App\Http\Requests;

use App\Models\CitizenRequest;
use App\Support\Privacy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCitizenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'citizen_name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^\+?[0-9 ()-]{8,20}$/'],
            'submission_type' => ['required', 'in:request,complaint,suggestion'],
            'category' => ['required', Rule::in(CitizenRequest::CATEGORIES)],
            'locality' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'consent' => ['required', 'accepted'],
            'privacy_notice_version' => ['required', Rule::in([Privacy::settings()['privacy_version']])],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'privacy_notice_version.required' => __('The privacy notice has changed. Refresh this page and review it before submitting again.'),
            'privacy_notice_version.in' => __('The privacy notice has changed. Refresh this page and review it before submitting again.'),
        ];
    }
}
