<?php

namespace Tests\Feature;

use App\Models\CitizenRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\OfficeMail;
use App\Support\Privacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class OperationsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function policy(array $changes = []): array
    {
        return array_replace([
            'intake_enabled' => 1, 'privacy_approved' => 1,
            'privacy_contact' => 'privacy@example.test', 'privacy_version' => 'approved-v1',
            'retention_days' => 180, 'backup_retention_days' => 30,
            'deletion_responsible' => 'Office operator', 'notification_email' => null,
        ], $changes);
    }

    public function test_admin_can_enable_pause_and_version_intake_from_settings_without_environment_edits(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/settings/operations')->assertOk()->assertSee('Citizen intake is closed');
        $this->put('/admin/settings/citizen-connect', $this->policy(['privacy_approved' => 0, 'privacy_contact' => null, 'retention_days' => 0]))
            ->assertSessionHasErrors(['privacy_approved', 'privacy_contact', 'retention_days']);
        $this->assertFalse(Privacy::ready());
        $this->put('/admin/settings/citizen-connect', $this->policy())->assertSessionHasNoErrors();
        $this->assertTrue(Privacy::ready());
        $this->get('/citizen-request')->assertOk()->assertSee('name="citizen_name"', false)->assertSee('value="approved-v1"', false);
        $this->get('/privacy')->assertOk()->assertSee('privacy@example.test')->assertSee('approved-v1')->assertDontSee('DRAFT —');

        $payload = ['citizen_name' => 'Private resident', 'mobile' => '+919876543210', 'submission_type' => 'request', 'category' => 'Other', 'description' => 'Please inspect the public street light.', 'consent' => 1, 'privacy_notice_version' => 'approved-v1'];
        $this->post('/citizen-request', $payload)->assertSessionHasNoErrors()->assertRedirect(route('citizen.confirmation'));
        $this->assertSame('approved-v1', CitizenRequest::firstOrFail()->privacy_notice_version);
        $this->put('/admin/settings/citizen-connect', $this->policy(['privacy_version' => 'approved-v2']))->assertSessionHasNoErrors();
        $this->from('/citizen-request')->post('/citizen-request', $payload)
            ->assertSessionHasErrors(['privacy_notice_version' => 'The privacy notice has changed. Refresh this page and review it before submitting again.']);
        $this->get('/citizen-request')->assertSee('value="approved-v2"', false)->assertDontSee('required checked', false);
        $this->put('/admin/settings/citizen-connect', $this->policy(['intake_enabled' => 0]))->assertSessionHasNoErrors();
        $this->get('/citizen-request')->assertOk()->assertDontSee('name="citizen_name"', false);
        $this->assertDatabaseCount('citizen_requests', 1);
    }

    public function test_assistants_cannot_read_or_change_privacy_and_mail_settings(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'assistant']));
        $this->get('/admin/settings/operations')->assertForbidden();
        $this->put('/admin/settings/citizen-connect', $this->policy())->assertForbidden();
        $this->put('/admin/settings/mail', [])->assertForbidden();
        $this->post('/admin/settings/mail/test')->assertForbidden();
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_smtp_password_is_encrypted_preserved_and_never_flashed_or_rendered(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = [
            'current_password' => 'password', 'smtp_enabled' => 1,
            'smtp_host' => 'smtp.example.test', 'smtp_port' => 587, 'smtp_security' => 'starttls',
            'smtp_username' => 'office', 'smtp_password' => 'ProviderSecret!123',
            'smtp_from_address' => 'office@example.test', 'smtp_from_name' => 'Ward office',
        ];
        $this->put('/admin/settings/mail', $data)->assertSessionHasNoErrors();
        $stored = Setting::where('key', 'office_mail')->value('value');
        $this->assertNotSame($data['smtp_password'], $stored['smtp_password']);
        $this->assertSame($data['smtp_password'], Crypt::decryptString($stored['smtp_password']));
        $this->get('/admin/settings/operations')->assertOk()->assertDontSee($data['smtp_password'])->assertDontSee($stored['smtp_password']);
        $this->assertSame('ward-office', OfficeMail::configure());
        $this->assertTrue(config('mail.mailers.ward-office.require_tls'));
        $this->assertSame($data['smtp_password'], config('mail.mailers.ward-office.password'));
        $data['smtp_password'] = '';
        $this->put('/admin/settings/mail', $data)->assertSessionHasNoErrors();
        $this->assertSame($stored['smtp_password'], Setting::where('key', 'office_mail')->value('value')['smtp_password']);
        $data['smtp_password'] = 'NeverFlashThis!123';
        $data['smtp_port'] = 99999;
        $this->put('/admin/settings/mail', $data)->assertSessionHasErrors('smtp_port');
        $this->assertNull(session()->getOldInput('smtp_password'));
        $data['smtp_port'] = 587;
        $data['current_password'] = 'incorrect';
        $this->put('/admin/settings/mail', $data)->assertSessionHasErrors('current_password');
    }

    public function test_mail_test_reports_configuration_or_delivery_failure_instead_of_false_success(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        config(['mail.default' => 'log']);
        $this->post('/admin/settings/mail/test')->assertSessionHasErrors('mail');
        config(['mail.default' => 'smtp']);
        $mailer = Mockery::mock(Mailer::class);
        $mailer->shouldReceive('raw')->once()->andThrow(new TransportException('Test transport unavailable'));
        Mail::shouldReceive('mailer')->with('smtp')->andReturn($mailer);
        $this->post('/admin/settings/mail/test')->assertSessionHasErrors('mail')->assertSessionMissing('success');
    }
}
