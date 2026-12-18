<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\ContentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private function record(string $kind, array $attributes = []): Model
    {
        $data = ['title' => 'Verified '.$kind, 'slug' => 'verified-'.$kind, 'description' => 'Approved description', 'is_published' => true, 'published_at' => now()->subDay()];
        if ($kind === 'activities') {
            $data += ['category' => 'Local work', 'status' => 'in_progress'];
        }
        if ($kind === 'events') {
            $data += ['event_date' => now()->addDay(), 'venue' => 'Approved venue', 'status' => 'upcoming'];
        }

        return ContentType::model($kind)::create(array_replace($data, $attributes));
    }

    public function test_publication_rules_are_identical_on_home_lists_details_and_sitemap(): void
    {
        foreach (array_keys(ContentType::MODELS) as $kind) {
            $visible = $this->record($kind);
            $future = $this->record($kind, ['title' => 'Future '.$kind, 'slug' => 'future-'.$kind, 'published_at' => now()->addDay()]);
            $draft = $this->record($kind, ['title' => 'Draft '.$kind, 'slug' => 'draft-'.$kind, 'is_published' => false]);
            $undated = $this->record($kind, ['title' => 'Undated '.$kind, 'slug' => 'undated-'.$kind, 'published_at' => null]);
            foreach (['/', route($kind.'.index'), '/sitemap.xml'] as $url) {
                $response = $this->get($url)->assertOk();
                if ($url !== '/sitemap.xml') {
                    $response->assertSee($visible->title);
                } else {
                    $response->assertSee(route($kind.'.show', $visible->slug), false);
                }
                foreach ([$future, $draft, $undated] as $private) {
                    $response->assertDontSee($private->title)->assertDontSee('/'.$private->slug);
                }
            }
            $this->get(route($kind.'.show', $visible->slug))->assertOk()->assertSee($visible->title);
            foreach ([$future, $draft, $undated] as $private) {
                $this->get(route($kind.'.show', $private->slug))->assertNotFound();
            }
            $this->get(route($kind.'.show', 'does-not-exist'))->assertNotFound();
        }
        $expired = $this->record('announcements', ['title' => 'Expired notice', 'slug' => 'expired-notice', 'expires_at' => now()->subMinute()]);
        foreach (['/', '/announcements', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($expired->title)->assertDontSee('/expired-notice');
        }
        $this->get('/announcements/expired-notice')->assertNotFound();
    }

    public function test_admin_can_create_update_publish_and_confirm_archive_each_content_type(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (array_keys(ContentType::MODELS) as $kind) {
            $data = [
                'title' => 'Approved '.$kind, 'description' => 'Verified text', 'is_published' => 1,
                'published_at' => now()->subMinute()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i'),
                'cover' => UploadedFile::fake()->image('cover.jpg'),
            ];
            if ($kind === 'activities') {
                $data += ['category' => 'Roads', 'status' => 'in_progress'];
            }
            if ($kind === 'events') {
                $data += ['event_date' => now()->addDay()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i'), 'venue' => 'Community office', 'status' => 'cancelled'];
            }
            $this->get('/admin/'.$kind.'/create')->assertOk();
            $this->post('/admin/'.$kind, $data)->assertSessionHasNoErrors()->assertRedirect();
            $item = ContentType::model($kind)::firstOrFail();
            Storage::disk('public')->assertExists($item->cover_image);
            $this->get('/admin/'.$kind)->assertOk()->assertSee($item->title);
            $this->get('/admin/'.$kind.'/'.$item->id.'/edit')->assertOk()->assertSee($item->title);
            $this->get(route($kind.'.show', $item->slug))->assertOk();
            $data['title'] = 'Updated '.$kind;
            $data['slug'] = $item->slug;
            $data['is_published'] = 0;
            unset($data['cover']);
            $this->put('/admin/'.$kind.'/'.$item->id, $data)->assertSessionHasNoErrors();
            $this->get(route($kind.'.show', $item->slug))->assertNotFound();
            $this->delete('/admin/'.$kind.'/'.$item->id)->assertSessionHasErrors('confirm_delete');
            $this->assertNotNull($item->fresh());
            $this->delete('/admin/'.$kind.'/'.$item->id, ['confirm_delete' => 1])->assertSessionHasNoErrors();
            $this->assertSoftDeleted($item);
        }
    }

    public function test_gallery_media_upload_captions_video_and_removal_work(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'assistant']));
        $data = ['title' => 'Community album', 'is_published' => 0, 'images' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.jpg')], 'new_media_alt' => 'Approved community gathering', 'video_url' => 'https://youtu.be/example', 'video_alt' => 'Meeting video'];
        $this->post('/admin/gallery', $data)->assertSessionHasNoErrors();
        $album = Gallery::firstOrFail();
        $this->assertCount(3, $album->media);
        $image = $album->media->first();
        Storage::disk('public')->assertExists($image->file_path);
        $this->put('/admin/gallery/'.$album->id, ['title' => $album->title, 'is_published' => 0, 'media_alt' => [$image->id => 'Updated caption'], 'media_order' => [$image->id => 5]])->assertSessionHasNoErrors();
        $this->assertSame('Updated caption', $image->fresh()->alt_text);
        $this->put('/admin/gallery/'.$album->id, ['title' => $album->title, 'is_published' => 0, 'remove_media' => [$image->id]])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($image->file_path);
        $this->assertCount(2, $album->fresh()->media);
    }

    public function test_gallery_accepts_twelve_five_megabyte_images_with_a_cover_but_rejects_larger_batches_and_files(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'assistant']));
        $data = ['title' => 'Approved gallery batch', 'publication_action' => 'draft'];
        $images = array_map(fn (int $number) => UploadedFile::fake()->image("photo-$number.jpg")->size(5120), range(1, 13));
        $this->post('/admin/gallery', $data + ['images' => $images])->assertSessionHasErrors('images');
        $this->post('/admin/gallery', $data + ['images' => [UploadedFile::fake()->image('oversize.jpg')->size(5121)]])
            ->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('galleries', 0);

        $this->post('/admin/gallery', $data + [
            'cover' => UploadedFile::fake()->image('cover.jpg')->size(5120),
            'images' => array_slice($images, 0, 12),
        ])->assertSessionHasNoErrors();
        $album = Gallery::firstOrFail();
        $this->assertCount(12, $album->media);
        Storage::disk('public')->assertExists($album->cover_image);
    }

    public function test_event_period_uses_time_and_does_not_invent_completion(): void
    {
        $past = $this->record('events', ['event_date' => now()->subDay()]);
        $cancelled = $this->record('events', ['title' => 'Cancelled meeting', 'slug' => 'cancelled-meeting', 'status' => 'cancelled']);
        $this->get('/events')->assertOk()->assertSee($cancelled->title)->assertDontSee($past->title);
        $this->get('/events?period=past')->assertOk()->assertSee($past->title)->assertSee('completion not confirmed')->assertDontSee($cancelled->title);
        $this->get('/events/'.$past->slug)->assertOk()->assertSee('Completion has not been confirmed.');
    }

    public function test_contact_and_share_links_are_encoded_and_content_is_escaped(): void
    {
        MemberProfile::create(['name' => 'Approved Member', 'phone' => '+91 98765 43210', 'whatsapp' => '+919876543210', 'email' => 'office@example.test']);
        $this->get('/contact')->assertOk()->assertSee('tel:+919876543210', false)->assertSee('https://wa.me/919876543210', false)->assertSee('mailto:office@example.test', false);
        $item = $this->record('activities', ['title' => 'Roads & parks', 'description' => '<script>alert(1)</script>']);
        $this->get('/my-work/'.$item->slug)->assertOk()->assertSee('https://wa.me/?text='.rawurlencode($item->title.' '.url('/my-work/'.$item->slug)), false)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_invalid_content_and_file_types_fail_validation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/activities', ['is_published' => 1, 'cover' => UploadedFile::fake()->create('script.php', 1, 'text/plain')])->assertSessionHasErrors(['title', 'description', 'category', 'status', 'published_at', 'cover']);
        $this->post('/admin/gallery', ['title' => 'Album', 'is_published' => 0, 'video_url' => 'https://unapproved.example/video'])->assertSessionHasErrors('video_url');
        $this->post('/admin/gallery', ['title' => ['malformed'], 'is_published' => 0, 'video_url' => ['malformed']])->assertSessionHasErrors(['title', 'video_url']);
    }

    public function test_local_event_time_is_stored_in_utc_and_rendered_in_site_timezone(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/events', [
            'title' => 'Scheduled office meeting', 'description' => 'Owner approved meeting details',
            'event_date' => '2027-01-15T10:30', 'venue' => 'Office', 'status' => 'upcoming',
            'is_published' => 1, 'published_at' => '2020-01-01T10:30',
        ])->assertSessionHasNoErrors();
        $event = Event::firstOrFail();
        $this->assertSame('2027-01-15 05:00:00', $event->event_date->format('Y-m-d H:i:s'));
        $this->get('/events/'.$event->slug)->assertOk()->assertSee('10:30 AM')->assertSee('Asia/Kolkata');
    }

    public function test_explicit_draft_publish_schedule_actions_and_private_preview_preserve_visibility_rules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['title' => 'Reviewed local update', 'description' => 'Approved details for the community.', 'category' => 'Roads', 'status' => 'completed', 'publication_action' => 'draft'];
        $this->post('/admin/activities', $data)->assertSessionHasNoErrors()->assertSessionHas('success', 'Saved as a draft. It is not visible on the public website.');
        $item = Activity::firstOrFail();
        $this->get('/my-work/'.$item->slug)->assertNotFound();
        $this->get('/admin/activities/'.$item->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee($item->title);
        $data['publication_action'] = 'publish';
        $this->put('/admin/activities/'.$item->id, $data)->assertSessionHasNoErrors();
        $this->get('/my-work/'.$item->slug)->assertOk()->assertSee($item->title);
        $data['publication_action'] = 'schedule';
        $data['published_at'] = now()->subHour()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i');
        $this->put('/admin/activities/'.$item->id, $data)->assertSessionHasErrors('published_at');
        $data['published_at'] = now()->addDay()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i');
        $this->put('/admin/activities/'.$item->id, $data)->assertSessionHasNoErrors();
        $this->assertSame('Scheduled', $item->fresh()->publicationState());
        $this->get('/my-work/'.$item->slug)->assertNotFound();
        auth()->logout();
        $this->get('/admin/activities/'.$item->id.'/preview')->assertRedirect('/login');
    }
}
