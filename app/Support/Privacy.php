<?php

namespace App\Support;

use App\Models\Setting;

class Privacy
{
    public static function settings(): array
    {
        return array_replace([
            'intake_enabled' => (bool) config('portfolio.privacy_approved'),
        ], config('portfolio'), Setting::where('key', 'citizen_connect')->value('value') ?? []);
    }

    public static function missingRequirements(): array
    {
        $settings = static::settings();
        $requirements = [
            'intake_enabled' => __('Enable citizen intake'),
            'privacy_approved' => __('Approve the privacy notice and handling policy'),
            'privacy_contact' => __('Provide a valid privacy contact email'),
            'retention_days' => __('Set the citizen data retention period'),
            'backup_retention_days' => __('Set the backup retention period'),
            'deletion_responsible' => __('Assign deletion responsibility'),
            'privacy_version' => __('Set an approved, non-draft notice version'),
        ];
        $valid = [
            'intake_enabled' => (bool) $settings['intake_enabled'],
            'privacy_approved' => (bool) $settings['privacy_approved'],
            'privacy_contact' => (bool) filter_var($settings['privacy_contact'], FILTER_VALIDATE_EMAIL),
            'retention_days' => (int) $settings['retention_days'] > 0,
            'backup_retention_days' => (int) $settings['backup_retention_days'] > 0,
            'deletion_responsible' => filled($settings['deletion_responsible']),
            'privacy_version' => filled($settings['privacy_version']) && ! str_starts_with(strtolower($settings['privacy_version']), 'draft'),
        ];

        return array_values(array_filter($requirements, fn (string $key): bool => ! $valid[$key], ARRAY_FILTER_USE_KEY));
    }

    public static function ready(): bool
    {
        return static::missingRequirements() === [];
    }
}
