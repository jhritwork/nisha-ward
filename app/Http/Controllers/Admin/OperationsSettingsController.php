<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCitizenSettingsRequest;
use App\Http\Requests\SaveMailSettingsRequest;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\OfficeMail;
use App\Support\Privacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OperationsSettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-branding');

        return view('admin.operations', [
            'policy' => Privacy::settings(),
            'missing' => Privacy::missingRequirements(),
            'mailSettings' => OfficeMail::settings(),
            'mailTransport' => config('mail.default'),
        ]);
    }

    public function updateCitizen(SaveCitizenSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['intake_enabled'] = $request->boolean('intake_enabled');
        $data['privacy_approved'] = $request->boolean('privacy_approved');
        DB::transaction(function () use ($data) {
            $setting = Setting::updateOrCreate(['key' => 'citizen_connect'], ['value' => $data]);
            AuditLog::record('citizen_settings.updated', $setting);
        });

        return back()->with('success', $data['intake_enabled'] ? __('Citizen intake is enabled.') : __('Citizen intake is paused. Settings have been saved.'));
    }

    public function updateMail(SaveMailSettingsRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['current_password', 'smtp_password', 'smtp_clear_password']);
        $data['smtp_enabled'] = $request->boolean('smtp_enabled');
        $old = Setting::where('key', 'office_mail')->value('value') ?? [];
        $data['smtp_password'] = $request->boolean('smtp_clear_password') ? null : ($old['smtp_password'] ?? null);
        if ($request->filled('smtp_password')) {
            $data['smtp_password'] = Crypt::encryptString($request->input('smtp_password'));
        }
        DB::transaction(function () use ($data) {
            $setting = Setting::updateOrCreate(['key' => 'office_mail'], ['value' => $data]);
            AuditLog::record('mail_settings.updated', $setting);
        });
        Mail::purge('ward-office');

        return back()->with('success', __('Mail settings saved. Send a test email to verify provider delivery.'));
    }

    public function testMail(Request $request): RedirectResponse
    {
        Gate::authorize('manage-branding');
        $mailer = OfficeMail::configure();
        if (in_array($mailer, ['log', 'array'], true)) {
            throw ValidationException::withMessages(['mail' => __('Configure a real mail transport before sending a test email.')]);
        }
        try {
            Mail::mailer($mailer)->raw(__('This is a test message from your ward office website. No citizen information is included.'), function ($message) use ($request) {
                $message->to($request->user()->email)->subject(__('Ward office email delivery test'));
            });
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Office SMTP test failed.', ['user_id' => $request->user()->id]);
            throw ValidationException::withMessages(['mail' => __('Email could not be sent. Check the provider settings and credentials.')]);
        }
        AuditLog::record('mail_settings.test_sent', $request->user());

        return back()->with('success', __('The mail provider accepted the test message. Check your admin inbox and spam folder.'));
    }
}
