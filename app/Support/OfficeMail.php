<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class OfficeMail
{
    public static function settings(): array
    {
        $settings = array_replace([
            'smtp_enabled' => false,
            'smtp_host' => null,
            'smtp_port' => 587,
            'smtp_security' => 'starttls',
            'smtp_username' => null,
            'smtp_from_address' => null,
            'smtp_from_name' => config('app.name'),
        ], Setting::where('key', 'office_mail')->value('value') ?? []);
        $settings['has_password'] = filled($settings['smtp_password'] ?? null);
        unset($settings['smtp_password']);

        return $settings;
    }

    public static function configure(): string
    {
        $settings = static::settings();
        if (! $settings['smtp_enabled']) {
            return config('mail.default');
        }
        $stored = Setting::where('key', 'office_mail')->value('value');
        config([
            'mail.mailers.ward-office' => [
                'transport' => 'smtp',
                'scheme' => $settings['smtp_security'] === 'smtps' ? 'smtps' : 'smtp',
                'host' => $settings['smtp_host'],
                'port' => (int) $settings['smtp_port'],
                'username' => $settings['smtp_username'],
                'password' => filled($stored['smtp_password'] ?? null) ? Crypt::decryptString($stored['smtp_password']) : null,
                'require_tls' => true,
                'timeout' => 10,
            ],
            'mail.from' => ['address' => $settings['smtp_from_address'], 'name' => $settings['smtp_from_name']],
        ]);

        return 'ward-office';
    }
}
