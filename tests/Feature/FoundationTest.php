<?php

namespace Tests\Feature;

use App\Models\MemberProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_is_honest_and_guest_cannot_access_office(): void
    {
        $this->get('/')->assertOk()->assertSee('A closer connection.')->assertSee('Bharatiya Janata Party');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_admin_can_save_profile_and_branding_without_coupling_them(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put('/admin/profile', ['name' => 'Approved Member', 'designation' => 'Ward Member', 'photo' => UploadedFile::fake()->image('portrait.jpg')])->assertSessionHasNoErrors();
        $this->put('/admin/settings', [
            'site_title' => 'Neighbourhood Office', 'party_name' => 'New identity', 'party_abbreviation' => 'NI',
            'show_party' => 1, 'primary_color' => '#663300', 'secondary_color' => '#176B3A',
            'accent_color' => '#FFB347', 'timezone' => 'Asia/Kolkata',
        ])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Approved Member')->assertSee('New identity')->assertSee('#663300');
        $this->assertSame('Approved Member', MemberProfile::first()->name);
        $this->assertSame('Neighbourhood Office', Setting::branding()['site_title']);
        Storage::disk('public')->assertExists(MemberProfile::first()->profile_photo);
    }

    public function test_assistant_and_inactive_staff_are_restricted(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $this->actingAs($assistant)->get('/admin/settings')->assertForbidden();
        $this->put('/admin/settings', [])->assertForbidden();
        $this->get('/admin/profile')->assertOk();
        $assistant->update(['is_active' => false]);
        $this->get('/admin')->assertForbidden();
    }

    public function test_home_banner_can_be_uploaded_replaced_and_removed_independently_of_the_portrait(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['name' => 'Approved Member', 'designation' => 'Ward Member', 'banner_alt' => 'An approved view of the neighbourhood'];
        $this->put('/admin/profile', [
            ...$data,
            'photo' => UploadedFile::fake()->image('portrait.jpg'),
            'banner' => UploadedFile::fake()->image('neighbourhood.jpg', 1920, 900),
        ])->assertSessionHasNoErrors();
        $member = MemberProfile::firstOrFail();
        $originalBanner = $member->banner_image;
        $portrait = $member->profile_photo;
        Storage::disk('public')->assertExists($originalBanner);
        $this->get('/')->assertOk()
            ->assertSee(Storage::disk('public')->url($originalBanner), false)
            ->assertSee(Storage::disk('public')->url($portrait), false)
            ->assertSee('alt="An approved view of the neighbourhood"', false)
            ->assertSee('content="'.Storage::disk('public')->url($originalBanner).'"', false);
        $this->get('/admin/profile')->assertOk()->assertSee('Homepage banner image');

        $this->put('/admin/profile', ['name' => $data['name'], 'designation' => $data['designation']])
            ->assertSessionHasErrors('banner_alt');
        $this->put('/admin/profile', $data)->assertSessionHasNoErrors();
        $this->assertSame($originalBanner, $member->fresh()->banner_image);
        $this->put('/admin/profile', [...$data, 'banner' => UploadedFile::fake()->image('updated.jpg')])->assertSessionHasNoErrors();
        $replacement = $member->fresh()->banner_image;
        $this->assertNotSame($originalBanner, $replacement);
        Storage::disk('public')->assertMissing($originalBanner);
        Storage::disk('public')->assertExists($replacement);

        $this->put('/admin/profile', [...$data, 'remove_banner' => 1])->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertNull($member->banner_image);
        $this->assertNull($member->banner_alt);
        $this->assertSame($portrait, $member->profile_photo);
        Storage::disk('public')->assertMissing($replacement);
        Storage::disk('public')->assertExists($portrait);
        $this->get('/')->assertOk()->assertDontSee('class="home-banner-image"', false)->assertSee('home-neighbourhood');
        $this->assertSame('Bharatiya Janata Party', Setting::branding()['party_name']);
    }

    public function test_home_banner_requires_an_image_description_and_valid_image_within_size_limit(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['name' => 'Approved Member', 'designation' => 'Ward Member'];
        $this->put('/admin/profile', [...$data, 'banner' => UploadedFile::fake()->image('wide.jpg')])
            ->assertSessionHasErrors('banner_alt');
        foreach ([
            UploadedFile::fake()->create('banner.svg', 1, 'image/svg+xml'),
            UploadedFile::fake()->image('large.jpg')->size(5121),
        ] as $invalidBanner) {
            $this->put('/admin/profile', [...$data, 'banner_alt' => 'A neighbourhood view', 'banner' => $invalidBanner])
                ->assertSessionHasErrors('banner');
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('member_profiles', 0);
    }

    public function test_invalid_colours_and_logo_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put('/admin/settings', [
            'site_title' => 'Office', 'show_party' => 0, 'primary_color' => '#ffffff',
            'secondary_color' => 'red;}', 'accent_color' => '#ffaa22', 'timezone' => 'Asia/Kolkata',
            'site_logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors(['primary_color', 'secondary_color', 'site_logo']);
        $this->put('/admin/settings', ['site_title' => 'Office', 'show_party' => 0, 'primary_color' => ['malformed'], 'secondary_color' => '#176B3A', 'accent_color' => '#FFB347', 'timezone' => 'Asia/Kolkata'])->assertSessionHasErrors('primary_color');
    }

    public function test_leadership_banner_can_be_replaced_hidden_and_removed_without_changing_the_member(): void
    {
        Storage::fake('public');
        $member = MemberProfile::create(['name' => 'Approved Member', 'designation' => 'Ward Member']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = [
            'site_title' => 'Office', 'party_name' => 'Approved Party', 'show_party' => 1,
            'primary_color' => '#C64F00', 'secondary_color' => '#176B3A',
            'accent_color' => '#FFB347', 'timezone' => 'Asia/Kolkata',
            'leadership_banner_alt' => 'Approved leadership portraits',
        ];
        $this->get('/')->assertOk()->assertDontSee('class="home-leadership-strip"', false);
        $this->put('/admin/settings', [...$data, 'leadership_banner' => UploadedFile::fake()->image('leaders.jpg', 1600, 300)])
            ->assertSessionHasNoErrors();
        $original = Setting::branding()['leadership_banner'];
        Storage::disk('public')->assertExists($original);
        $this->get('/')->assertOk()->assertSeeInOrder(['class="home-leadership-strip"', 'class="home-banner '], false)
            ->assertSee('alt="Approved leadership portraits"', false);
        $this->get('/about')->assertOk()->assertDontSee('class="home-leadership-strip"', false);
        $this->put('/admin/settings', $data)->assertSessionHasNoErrors();
        $this->assertSame($original, Setting::branding()['leadership_banner']);
        $this->put('/admin/settings', [...$data, 'show_party' => 0])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSee('class="home-leadership-strip"', false);
        Storage::disk('public')->assertExists($original);
        $this->put('/admin/settings', [...$data, 'leadership_banner' => UploadedFile::fake()->image('replacement.jpg', 1600, 300), 'remove_leadership_banner' => 1])
            ->assertSessionHasNoErrors();
        $replacement = Setting::branding()['leadership_banner'];
        Storage::disk('public')->assertMissing($original);
        Storage::disk('public')->assertExists($replacement);
        $this->put('/admin/settings', [...$data, 'remove_leadership_banner' => 1])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($replacement);
        $this->assertNull(Setting::branding()['leadership_banner']);
        $this->assertNull(Setting::branding()['leadership_banner_alt']);
        $this->assertSame('Approved Member', $member->fresh()->name);
    }

    public function test_leadership_banner_requires_description_and_safe_images_and_is_admin_only(): void
    {
        Storage::fake('public');
        $data = [
            'site_title' => 'Office', 'party_name' => 'Approved Party', 'show_party' => 1,
            'primary_color' => '#C64F00', 'secondary_color' => '#176B3A',
            'accent_color' => '#FFB347', 'timezone' => 'Asia/Kolkata',
        ];
        $this->actingAs(User::factory()->create(['role' => 'assistant']))
            ->put('/admin/settings', [...$data, 'leadership_banner' => UploadedFile::fake()->image('leaders.jpg')])
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put('/admin/settings', [...$data, 'leadership_banner' => UploadedFile::fake()->image('leaders.jpg')])
            ->assertSessionHasErrors('leadership_banner_alt');
        foreach ([
            UploadedFile::fake()->create('leaders.svg', 1, 'image/svg+xml'),
            UploadedFile::fake()->image('large.jpg')->size(5121),
        ] as $image) {
            $this->put('/admin/settings', [...$data, 'leadership_banner' => $image, 'leadership_banner_alt' => 'Approved leaders'])
                ->assertSessionHasErrors('leadership_banner');
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull(Setting::branding()['leadership_banner']);
        $this->withSession(['locale' => 'hi'])->get('/admin/settings')->assertOk()
            ->assertSee('नेतृत्व बैनर')->assertSee('नेतृत्व बैनर का विवरण');
    }

    public function test_brand_assets_and_neutral_mode_persist_in_shared_metadata(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = [
            'site_title' => 'Independent Office', 'party_name' => 'Bharatiya Janata Party', 'party_abbreviation' => 'BJP',
            'show_party' => 1, 'primary_color' => '#C64F00', 'secondary_color' => '#176B3A',
            'accent_color' => '#FFB347', 'timezone' => 'Asia/Kolkata',
            'site_logo' => UploadedFile::fake()->image('site.png'), 'party_logo' => UploadedFile::fake()->image('party.png'),
            'favicon' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ];
        $this->put('/admin/settings', $data)->assertSessionHasNoErrors();
        $old = Setting::branding();
        foreach (['site_logo', 'party_logo', 'favicon'] as $asset) {
            Storage::disk('public')->assertExists($old[$asset]);
        }
        $this->get('/')->assertOk()->assertSee('content="Independent Office"', false)->assertSee(Storage::disk('public')->url($old['site_logo']), false);
        unset($data['site_logo'], $data['party_logo'], $data['favicon']);
        $data['show_party'] = 0;
        $data['remove_party_logo'] = 1;
        $data['site_logo'] = UploadedFile::fake()->image('replacement.png');
        $this->put('/admin/settings', $data)->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSee('Bharatiya Janata Party')->assertDontSee($old['party_logo']);
        Storage::disk('public')->assertMissing($old['site_logo']);
        Storage::disk('public')->assertMissing($old['party_logo']);
        Storage::disk('public')->assertExists(Setting::branding()['site_logo']);
    }

    public function test_account_creation_refuses_noninteractive_password_provisioning(): void
    {
        $this->artisan('portfolio:create-admin', ['--no-interaction' => true])->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_profile_removal_is_admin_only_confirmed_and_separate_from_branding(): void
    {
        Storage::fake('public');
        $photo = UploadedFile::fake()->image('portrait.jpg')->store('profile', 'public');
        $banner = UploadedFile::fake()->image('banner.jpg')->store('profile/banners', 'public');
        MemberProfile::create(['name' => 'Approved Member', 'designation' => 'Ward Member', 'profile_photo' => $photo, 'banner_image' => $banner, 'banner_alt' => 'Approved neighbourhood view']);
        $this->actingAs(User::factory()->create(['role' => 'assistant']))->delete('/admin/profile')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete('/admin/profile')->assertSessionHasErrors(['confirm_name', 'confirm_delete']);
        $this->delete('/admin/profile', ['confirm_name' => 'Approved Member', 'confirm_delete' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('member_profiles', 0);
        Storage::disk('public')->assertMissing($photo);
        Storage::disk('public')->assertMissing($banner);
        $this->assertSame('Bharatiya Janata Party', Setting::branding()['party_name']);
    }

    public function test_fortify_only_authenticates_active_staff_and_throttles_attempts(): void
    {
        $this->post('/login', ['email' => ['malformed'], 'password' => ['malformed']])->assertSessionHasErrors(['email', 'password']);
        $user = User::factory()->create(['role' => 'admin', 'password' => 'SecurePassword!123', 'is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePassword!123'])->assertSessionHasErrors();
        $this->assertGuest();
        $user->update(['is_active' => true]);
        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePassword!123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'incorrect']);
        }
        $response->assertTooManyRequests();
    }
}
