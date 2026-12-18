<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_navigation_is_grouped_and_marks_the_current_section_on_nested_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin/activities/create')->assertOk()
            ->assertSee('data-bs-target="#admin-navigation"', false)
            ->assertSee('aria-controls="admin-navigation" aria-expanded="false"', false)
            ->assertSee('class="collapse d-lg-block" id="admin-navigation"', false)
            ->assertSeeInOrder(['Overview', 'Dashboard', 'Content', 'Member Profile', 'My Work', 'Office', 'Citizen Requests', 'Account', 'My account', 'Staff accounts'])
            ->assertSee('href="'.route('admin.settings.edit').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('Signed in as')
            ->assertSee($admin->name);

        $this->assertMatchesRegularExpression(
            '~aria-current="page"\s+href="'.preg_quote(route('admin.activities.index'), '~').'"~',
            $response->getContent(),
        );
    }

    public function test_assistant_menu_keeps_account_access_but_hides_admin_only_links(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $response = $this->actingAs($assistant)->get('/admin/account')->assertOk()
            ->assertSee('href="'.route('admin.requests.index').'"', false)
            ->assertDontSee('href="'.route('admin.settings.edit').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('action="'.route('logout').'"', false);

        $this->assertMatchesRegularExpression(
            '~aria-current="page"\s+href="'.preg_quote(route('admin.account.edit'), '~').'"~',
            $response->getContent(),
        );

        $this->post('/logout')->assertRedirect('/');
        $this->get('/login')->assertOk()->assertDontSee('id="admin-navigation"', false);
    }

    public function test_admin_can_manage_staff_but_cannot_deactivate_or_demote_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $data = ['current_password' => 'password', 'name' => 'Office assistant', 'email' => 'assistant@example.test', 'role' => 'assistant', 'is_active' => 1, 'password' => 'NewStaffAccess!123', 'password_confirmation' => 'NewStaffAccess!123'];
        $this->post('/admin/users', $data)->assertSessionHasNoErrors()->assertRedirect('/admin/users');
        $assistant = User::where('email', $data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $assistant->password));
        $this->get('/admin/users')->assertOk()->assertSee('Office assistant');
        $this->get('/admin/users/'.$assistant->id.'/edit')->assertOk();
        unset($data['password'], $data['password_confirmation']);
        $data['is_active'] = 0;
        $this->put('/admin/users/'.$assistant->id, $data)->assertSessionHasNoErrors();
        $this->assertFalse($assistant->fresh()->is_active);
        $this->put('/admin/users/'.$admin->id, [...$data, 'email' => $admin->email])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->actingAs($assistant->fresh())->get('/admin')->assertForbidden();
    }

    public function test_assistant_can_change_own_password_but_cannot_manage_staff_or_escalate_privileges(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        DB::table('sessions')->insert(['id' => 'another-device', 'user_id' => $assistant->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($assistant)->get('/admin/users')->assertForbidden();
        $this->post('/admin/users', [])->assertForbidden();
        $this->get('/admin/account')->assertOk();
        $data = ['name' => $assistant->name, 'email' => $assistant->email, 'current_password' => 'wrong', 'password' => 'ChangedPrivate!123', 'password_confirmation' => 'ChangedPrivate!123', 'role' => 'admin'];
        $this->put('/admin/account', $data)->assertSessionHasErrors('current_password');
        $data['current_password'] = 'password';
        $this->put('/admin/account', $data)->assertSessionHasNoErrors();
        $assistant->refresh();
        $this->assertSame('assistant', $assistant->role);
        $this->assertTrue(Hash::check('ChangedPrivate!123', $assistant->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'another-device']);
    }

    public function test_staff_account_changes_require_admin_password_and_recovery_refuses_noninteractive_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New staff', 'email' => 'staff@example.test', 'role' => 'assistant',
            'is_active' => 1, 'password' => 'NewStaffAccess!123', 'password_confirmation' => 'NewStaffAccess!123',
        ])->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('users', 1);
        $this->artisan('portfolio:reset-password', ['--no-interaction' => true])->assertFailed();
    }
}
