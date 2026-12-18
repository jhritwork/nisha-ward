<?php

namespace App\Http\Requests;

use App\Models\Setting;
use App\Support\ContentType;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveContentRequest extends FormRequest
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
        $kind = $this->route('kind');
        $model = new (ContentType::model($kind));
        $rules = [
            'publication_action' => ['nullable', Rule::in(['draft', 'publish', 'schedule', 'save'])],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($model->getTable(), 'slug')->ignore($this->route('id'))],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => [$kind === 'gallery' ? 'nullable' : 'required', 'string', 'max:50000'],
            'is_published' => ['required', 'boolean'],
            'published_at' => ['bail', 'nullable', 'required_if:is_published,1', 'date_format:Y-m-d\TH:i', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($this->input('publication_action') === 'schedule' && Carbon::createFromFormat('!Y-m-d\TH:i', $value, Setting::branding()['timezone'])->lessThanOrEqualTo(now())) {
                    $fail(__('Choose a future publication time when scheduling.'));
                }
            }],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['nullable', 'boolean'],
        ];
        if ($kind === 'activities') {
            $rules += [
                'category' => ['required', 'string', 'max:100'],
                'status' => ['required', 'in:proposed,in_progress,completed,on_hold'],
                'location' => ['nullable', 'string', 'max:255'],
                'activity_date' => ['nullable', 'date_format:Y-m-d'],
            ];
        }
        if ($kind === 'events') {
            $rules += [
                'event_date' => ['required', 'date_format:Y-m-d\TH:i'],
                'venue' => ['required', 'string', 'max:255'],
                'location_url' => ['nullable', 'url:http,https', 'max:2048'],
                'status' => ['required', 'in:upcoming,completed,cancelled'],
            ];
        }
        if ($kind === 'announcements') {
            $rules['expires_at'] = ['nullable', 'date_format:Y-m-d\TH:i', 'after:published_at'];
        }
        if (in_array($kind, ['activities', 'gallery'], true)) {
            $rules += [
                'images' => ['nullable', 'array', 'max:12'],
                'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
                'new_media_alt' => ['nullable', 'string', 'max:255'],
                'media_alt' => ['nullable', 'array'],
                'media_alt.*' => ['nullable', 'string', 'max:255'],
                'media_order' => ['nullable', 'array'],
                'media_order.*' => ['required', 'integer', 'min:0', 'max:9999'],
                'remove_media' => ['nullable', 'array'],
                'remove_media.*' => ['integer'],
            ];
        }
        if ($kind === 'gallery') {
            $rules['video_url'] = ['bail', 'nullable', 'string', 'url:https', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! in_array(strtolower(parse_url($value, PHP_URL_HOST) ?? ''), ['youtube.com', 'www.youtube.com', 'youtu.be', 'vimeo.com', 'www.vimeo.com'], true)) {
                    $fail(__('Use an HTTPS YouTube or Vimeo video link.'));
                }
            }];
            $rules['video_alt'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('publication_action') === 'draft') {
            $this->merge(['is_published' => 0]);
        } elseif ($this->input('publication_action') === 'publish') {
            $this->merge(['is_published' => 1, 'published_at' => now()->timezone(Setting::branding()['timezone'])->format('Y-m-d\TH:i')]);
        } elseif ($this->input('publication_action') === 'schedule') {
            $this->merge(['is_published' => 1]);
        }
        if (! $this->filled('slug')) {
            $title = $this->input('title', '');
            $this->merge(['slug' => (is_string($title) ? Str::slug($title) : '') ?: strtolower(Str::random(16))]);
        }
    }
}
