<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\CitizenRequest;
use App\Models\Event;
use App\Models\MemberProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_localizes_public_copy_without_translating_authored_profile_values(): void
    {
        $member = MemberProfile::create([
            'name' => 'Welcome back.',
            'designation' => 'Ward Member',
            'biography' => 'Save changes',
            'city' => 'City',
        ]);

        $this->get('/about')->assertOk()->assertSee('A little about me.');
        $this->get('/language/hi')->assertRedirect(route('home'))->assertSessionHas('locale', 'hi');
        $this->get('/about')->assertOk()
            ->assertSee('lang="hi"', false)->assertSee('मेरे बारे में कुछ बातें।')
            ->assertSee('<h1>Welcome back.</h1>', false)->assertSee('Save changes')
            ->assertSee('<dd class="col-8">City</dd>', false)
            ->assertDontSee('A little about me.');
        $this->get('/')->assertOk()->assertSee('स्थानीय कार्य।')->assertSee('Welcome back.');
        $this->assertSame('Save changes', $member->fresh()->biography);

        $this->get('/language/en')->assertRedirect(route('home'))->assertSessionHas('locale', 'en');
        $this->get('/about')->assertOk()->assertSee('A little about me.')->assertDontSee('मेरे बारे में कुछ बातें।');
    }

    public function test_hindi_event_dates_statuses_pagination_and_sharing_do_not_change_content(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 1));
        $event = Event::create([
            'title' => 'Read more',
            'slug' => 'authored-event',
            'description' => 'Save changes',
            'venue' => 'Office address',
            'event_date' => '2026-04-04 10:00:00',
            'status' => 'upcoming',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        for ($number = 1; $number <= 9; $number++) {
            Event::create([
                'title' => 'Community event '.$number, 'slug' => 'event-'.$number,
                'event_date' => '2026-04-05 10:00:00', 'venue' => 'Community venue',
                'is_published' => true, 'published_at' => now()->subDay(),
            ]);
        }

        $this->withSession(['locale' => 'hi'])->get('/events')->assertOk()
            ->assertSee('बीती तिथियाँ')->assertSee('आगामी')->assertSee('अप्रैल')->assertSee('अगला')
            ->assertSee('Read more')->assertDontSee('Search published updates');
        $this->get('/events/'.$event->slug)->assertOk()
            ->assertSee('शनिवार')->assertSee('अप्रैल')->assertSee('Save changes')->assertSee('Office address')
            ->assertSee('data-copied="लिंक कॉपी हो गया।"', false)
            ->assertSee('data-copy-link="यह लिंक कॉपी करें: :url"', false)
            ->assertSee('data-share-error="साझा नहीं किया जा सका। यह लिंक कॉपी करें: :url"', false);
        $this->assertSame('upcoming', $event->fresh()->status);
        $this->assertSame('Read more', $event->fresh()->title);
        $this->get('/language/en')->assertRedirect(route('home'));
        $this->get('/events')->assertOk()->assertSee('04 Apr 2026');
    }

    public function test_hindi_staff_forms_navigation_and_success_messages_are_localized(): void
    {
        $staff = User::factory()->create(['role' => 'admin', 'name' => 'Save changes']);
        $this->actingAs($staff)->withSession(['locale' => 'hi']);

        foreach ([
            '/admin' => 'अपने वार्ड की स्पष्ट जानकारी।',
            '/admin/profile' => 'पार्षद का परिचय दें',
            '/admin/settings' => 'वेबसाइट और राजनीतिक दल की पहचान',
            '/admin/settings/operations' => 'नागरिक संवाद और ईमेल',
            '/admin/account' => 'मेरा खाता',
            '/admin/users' => 'कर्मचारी खाते',
            '/admin/users/create' => 'कर्मचारी खाता बनाएँ',
            '/admin/activities/create' => 'सामग्री का विवरण',
            '/admin/requests' => 'नागरिक अनुरोध',
        ] as $url => $heading) {
            $this->get($url)->assertOk()->assertSee($heading)->assertSee('Save changes')
                ->assertSee('मेरा खाता')->assertSee('कर्मचारी खाते')
                ->assertSee('मेनू')->assertSee('अवलोकन')->assertSee('सामग्री')
                ->assertSee('इस नाम से प्रवेश किया है');
        }

        $this->put('/admin/profile', ['name' => 'Read more', 'designation' => 'Ward Member'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'पार्षद परिचय सहेज लिया गया।');
        $this->get('/admin/profile')->assertOk()->assertSee('पार्षद परिचय सहेज लिया गया।')->assertSee('Read more');
        $this->assertSame('Read more', MemberProfile::firstOrFail()->name);
    }

    public function test_hindi_consent_and_policy_preserve_configured_values_and_submitted_information(): void
    {
        $this->enableCitizenIntake();
        $this->withSession(['locale' => 'hi'])->get('/citizen-request')->assertOk()
            ->assertSee('आपका मोहल्ला।')->assertSee('आपका नाम')
            ->assertSee('पढ़ ली है')->assertSee('सहमति देता/देती हूँ।')
            ->assertSee('आधिकारिक पंजीकरण नहीं होता')
            ->assertSee('name="privacy_notice_version" value="approved-localization-1"', false)
            ->assertSee('value="Road / pothole"', false)->assertSee('सड़क / गड्ढा');
        $this->get('/privacy')->assertOk()->assertSee('आपकी जानकारी कौन देख सकता है?')
            ->assertSee('प्राप्ति से 180 दिन')->assertSee('30 दिन')
            ->assertSee('Designated office operator')->assertSee('privacy@example.test')
            ->assertSee('इंटरफ़ेस अंग्रेज़ी और हिंदी में उपलब्ध है।')
            ->assertSee('कार्यालय द्वारा दर्ज की गई सामग्री')
            ->assertSee('संचालक को इस सूचना')
            ->assertDontSee('अनुवाद की संरचना उपलब्ध है');

        $this->post('/citizen-request', [
            'citizen_name' => 'Welcome back.', 'mobile' => '+919876543210',
            'submission_type' => 'complaint', 'category' => 'Road / pothole',
            'description' => 'This private concern must remain exactly as written.',
            'consent' => 1, 'privacy_notice_version' => 'approved-localization-1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('citizen.confirmation'));
        $record = CitizenRequest::firstOrFail();
        $this->assertSame('Welcome back.', $record->citizen_name);
        $this->assertSame('Road / pothole', $record->category);
        $this->get('/citizen-request/confirmation')->assertOk()->assertSee('अनुरोध प्राप्त हुआ')
            ->assertSee($record->reference_number)->assertDontSee($record->citizen_name)->assertDontSee($record->mobile);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/requests/'.$record->id)->assertOk()
            ->assertSee('नया')->assertSee('सड़क / गड्ढा')
            ->assertSee('Welcome back.')->assertSee($record->description)
            ->assertSee('यह कभी प्रकाशित नहीं होती')->assertSee('इसे वापस नहीं किया जा सकता।');
        $this->get('/')->assertOk()->assertDontSee($record->mobile)->assertDontSee($record->reference_number);
    }

    public function test_hindi_validation_and_authentication_errors_use_translated_field_names(): void
    {
        $this->enableCitizenIntake();
        $this->withSession(['locale' => 'hi'])->post('/citizen-request', [])
            ->assertSessionHasErrors([
                'citizen_name' => 'आपका नाम आवश्यक है।',
                'mobile' => 'मोबाइल नंबर आवश्यक है।',
                'consent' => 'सहमति आवश्यक है।',
            ]);
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/citizen-request')->assertOk()->assertSee('कृपया प्रपत्र की जाँच करें।')
            ->assertSee('आपका नाम आवश्यक है।');
        $this->post('/login', ['email' => 'missing@example.test', 'password' => 'Wrong-Password-123!'])
            ->assertSessionHasErrors(['email' => 'ये प्रवेश विवरण हमारे अभिलेखों से मेल नहीं खाते।']);
        $this->get('/login')->assertOk()->assertSee('कर्मचारी प्रवेश')->assertSee('ईमेल पता');

        $this->get('/language/en')->assertRedirect(route('home'))->assertSessionHas('locale', 'en');
        $this->post('/login', [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    }

    public function test_private_previews_are_localized_noindexed_and_have_no_share_controls(): void
    {
        $item = Activity::create([
            'title' => 'Read more', 'slug' => 'private-localization', 'description' => 'Save changes',
            'category' => 'Category', 'status' => 'in_progress', 'is_published' => false,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->withSession(['locale' => 'hi']);
        $this->get(route('admin.activities.preview', $item->id))->assertOk()
            ->assertSee('निजी पूर्वावलोकन — यह जानकारी सार्वजनिक नहीं है।')
            ->assertSee('name="robots" content="noindex,nofollow"', false)
            ->assertSee('Read more')->assertSee('Save changes')->assertSee('प्रगति पर')
            ->assertDontSee('data-share', false)->assertDontSee('data-copy', false);
        $this->get('/my-work/'.$item->slug)->assertNotFound();
    }

    public function test_implicit_content_form_submission_defaults_to_preserving_visibility(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/activities/create')->assertOk()
            ->assertSeeInOrder(['name="publication_action" value="draft"', 'name="publication_action" value="publish"'], false);

        $item = Activity::create([
            'title' => 'Existing draft', 'slug' => 'existing-draft',
            'category' => 'Roads', 'status' => 'proposed', 'is_published' => false,
        ]);
        $this->get(route('admin.activities.edit', $item->id))->assertOk()
            ->assertSeeInOrder(['name="publication_action" value="save"', 'name="publication_action" value="publish"'], false);
    }

    private function enableCitizenIntake(): void
    {
        Setting::create(['key' => 'citizen_connect', 'value' => [
            'intake_enabled' => true, 'privacy_approved' => true,
            'privacy_contact' => 'privacy@example.test', 'privacy_version' => 'approved-localization-1',
            'retention_days' => 180, 'backup_retention_days' => 30,
            'deletion_responsible' => 'Designated office operator', 'notification_email' => null,
        ]]);
    }
}
