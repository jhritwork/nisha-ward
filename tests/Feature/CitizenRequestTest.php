<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CitizenRequest;
use App\Models\User;
use App\Notifications\CitizenRequestReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CitizenRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'portfolio.privacy_approved' => true,
            'portfolio.privacy_contact' => 'privacy@example.test',
            'portfolio.privacy_version' => '2026-12-approved',
            'portfolio.retention_days' => 180,
            'portfolio.backup_retention_days' => 30,
            'portfolio.deletion_responsible' => 'Designated office operator',
        ]);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'citizen_name' => 'Private Citizen',
            'mobile' => '+919876543210',
            'submission_type' => 'complaint',
            'category' => 'Road / pothole',
            'locality' => 'Private locality',
            'description' => 'A road surface requires inspection near our locality.',
            'consent' => 1,
            'privacy_notice_version' => config('portfolio.privacy_version'),
            'website' => '',
        ], $overrides);
    }

    private function submit(array $overrides = []): CitizenRequest
    {
        $this->post('/citizen-request', $this->payload($overrides))->assertSessionHasNoErrors()->assertRedirect(route('citizen.confirmation'));

        return CitizenRequest::latest('id')->firstOrFail();
    }

    public function test_intake_waits_for_explicit_privacy_approval_and_complete_policy(): void
    {
        config(['portfolio.privacy_approved' => false]);
        $this->get('/citizen-request')->assertOk()->assertSee('Citizen intake is not open yet.')->assertDontSee('name="citizen_name"', false);
        $this->post('/citizen-request', $this->payload())->assertServiceUnavailable();
        $this->assertDatabaseCount('citizen_requests', 0);
        config(['portfolio.privacy_approved' => true, 'portfolio.retention_days' => null]);
        $this->post('/citizen-request', $this->payload())->assertServiceUnavailable();
        $this->get('/privacy')->assertOk()->assertSee('NOT YET APPROVED');
    }

    public function test_valid_request_has_private_photo_consent_initial_history_and_one_time_confirmation(): void
    {
        $record = $this->submit(['attachment' => UploadedFile::fake()->image('photo.jpg')]);
        $this->assertMatchesRegularExpression('/^WO-[A-F0-9]{20}$/', $record->reference_number);
        $this->assertSame('2026-12-approved', $record->privacy_notice_version);
        $this->assertNotNull($record->privacy_consent_at);
        $this->assertSame('new', $record->updates->first()->new_status);
        Storage::disk('local')->assertExists($record->attachment_path);
        Storage::disk('public')->assertMissing($record->attachment_path);
        $response = $this->get('/citizen-request/confirmation')->assertOk()->assertSee($record->reference_number)->assertDontSee($record->citizen_name)->assertDontSee($record->mobile);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get('/citizen-request/confirmation')->assertNotFound();
        foreach (['/citizen-request/'.$record->reference_number, '/requests/'.$record->reference_number, '/storage/'.$record->attachment_path, '/admin/requests/'.$record->id.'/attachment'] as $url) {
            $response = $this->get($url);
            $this->assertContains($response->status(), [302, 404]);
            $response->assertDontSee($record->citizen_name)->assertDontSee($record->mobile);
        }
        foreach (['/', '/about', '/my-work', '/events', '/announcements', '/gallery', '/contact', '/privacy', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($record->citizen_name)->assertDontSee($record->mobile)->assertDontSee($record->reference_number);
        }
    }

    public function test_types_are_independent_and_references_are_random_unique(): void
    {
        $references = [];
        foreach (['request', 'complaint', 'suggestion'] as $type) {
            $record = $this->submit(['submission_type' => $type, 'category' => 'Other']);
            $this->assertSame($type, $record->submission_type);
            $this->assertSame('Other', $record->category);
            $references[] = $record->reference_number;
        }
        $this->assertCount(3, array_unique($references));
        $this->assertNotSame(substr($references[0], -6), substr($references[1], -6));
    }

    public function test_invalid_fields_honeypot_consent_and_uploads_are_rejected(): void
    {
        $this->post('/citizen-request', $this->payload([
            'citizen_name' => '', 'mobile' => 'not-a-phone', 'category' => 'invalid',
            'submission_type' => 'municipal_registration', 'description' => 'short',
            'consent' => 0, 'website' => 'https://spam.example',
            'attachment' => UploadedFile::fake()->create('payload.php', 1, 'text/plain'),
        ]))->assertSessionHasErrors(['citizen_name', 'mobile', 'category', 'submission_type', 'description', 'consent', 'website', 'attachment']);
        $this->assertDatabaseCount('citizen_requests', 0);
    }

    public function test_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/citizen-request', $this->payload())->assertRedirect();
        }
        $this->post('/citizen-request', $this->payload())->assertTooManyRequests();
        $this->assertDatabaseCount('citizen_requests', 3);
    }

    public function test_staff_status_history_notes_attachment_and_pii_free_audit(): void
    {
        $record = $this->submit(['attachment' => UploadedFile::fake()->image('photo.jpg')]);
        $staff = User::factory()->create(['role' => 'assistant']);
        $this->actingAs($staff)->get('/admin/requests')->assertOk()->assertSee($record->reference_number);
        $this->get('/admin/requests/'.$record->id)->assertOk()->assertSee($record->citizen_name);
        $this->get('/admin/requests/'.$record->id.'/attachment')->assertOk()->assertDownload();
        $this->patch('/admin/requests/'.$record->id, ['status' => 'in_progress', 'note' => 'Office is reviewing the location.', 'visibility' => 'internal'])->assertSessionHasNoErrors();
        $this->patch('/admin/requests/'.$record->id, ['status' => 'resolved', 'note' => 'Please contact the office for the update.', 'visibility' => 'citizen_visible'])->assertSessionHasNoErrors();
        $this->assertSame('resolved', $record->fresh()->status);
        $this->assertNotNull($record->fresh()->resolved_at);
        $this->assertCount(3, $record->fresh()->updates);
        $latest = $record->fresh()->updates->first();
        $this->assertSame('in_progress', $latest->old_status);
        $this->assertSame('resolved', $latest->new_status);
        $this->assertSame('citizen_visible', $latest->visibility);
        $this->patch('/admin/requests/'.$record->id, ['status' => 'resolved', 'visibility' => 'internal'])->assertSessionHasErrors('note');
        $audit = AuditLog::all()->toJson();
        $this->assertStringNotContainsString($record->citizen_name, $audit);
        $this->assertStringNotContainsString($record->mobile, $audit);
        $staff->update(['is_active' => false]);
        $this->get('/admin/requests/'.$record->id.'/attachment')->assertForbidden();
    }

    public function test_permanent_deletion_requires_admin_and_typed_reference(): void
    {
        $record = $this->submit(['attachment' => UploadedFile::fake()->image('photo.jpg')]);
        $this->actingAs(User::factory()->create(['role' => 'assistant']))->delete('/admin/requests/'.$record->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete('/admin/requests/'.$record->id)->assertSessionHasErrors(['confirm_delete', 'confirm_reference']);
        $this->delete('/admin/requests/'.$record->id, ['confirm_delete' => 1, 'confirm_reference' => $record->reference_number])->assertRedirect('/admin/requests');
        $this->assertDatabaseMissing('citizen_requests', ['id' => $record->id]);
        $this->assertDatabaseMissing('request_updates', ['citizen_request_id' => $record->id]);
        Storage::disk('local')->assertMissing($record->attachment_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.permanently_deleted', 'subject_id' => $record->id]);
    }

    public function test_staff_search_and_filters_keep_citizen_pii_out_of_urls(): void
    {
        $matching = $this->submit();
        $other = $this->submit(['citizen_name' => 'Different Citizen', 'category' => 'Water supply']);
        $this->actingAs(User::factory()->create(['role' => 'assistant']));
        $this->post('/admin/requests/filter', ['q' => $matching->mobile, 'category' => $matching->category, 'status' => 'new'])->assertRedirect('/admin/requests');
        $this->get('/admin/requests')->assertOk()->assertSee($matching->reference_number)->assertDontSee($other->reference_number);
        $this->post('/admin/requests/filter', ['clear' => 1])->assertRedirect('/admin/requests');
        $this->get('/admin/requests')->assertOk()->assertSee($matching->reference_number)->assertSee($other->reference_number);
    }

    public function test_configured_notification_contains_no_citizen_pii_and_failure_does_not_lose_request(): void
    {
        config(['portfolio.notification_email' => 'office@example.test']);
        Notification::fake();
        $record = $this->submit();
        Notification::assertSentOnDemand(CitizenRequestReceived::class, function ($notification, $channels, $notifiable) use ($record) {
            $text = json_encode($notification->toMail($notifiable)->toArray());
            $this->assertStringNotContainsString($record->citizen_name, $text);
            $this->assertStringNotContainsString($record->mobile, $text);

            return $notification->reference === $record->reference_number;
        });
        Notification::shouldReceive('route')->andThrow(new \RuntimeException('Email transport unavailable'));
        $this->submit();
        $this->assertDatabaseCount('citizen_requests', 2);
        $this->get('/citizen-request/confirmation')->assertOk()->assertSee('Email notification to the office was unavailable');
    }
}
