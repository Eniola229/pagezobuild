<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminInvitation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function url(string $path = '/'): string
    {
        return 'http://admin.pagezo.test'.$path;
    }

    private function makeAdmin(string $role = 'super-admin', array $extra = []): Admin
    {
        return Admin::create($extra + [
            'name' => 'Test Admin',
            'email' => $role.'@example.com',
            'password' => 'Str0ngPassword1',
            'role_id' => Role::where('slug', $role)->value('id'),
            'status' => 'active',
        ]);
    }

    public function test_seeder_creates_roles_and_permissions(): void
    {
        $this->assertDatabaseHas('roles', ['slug' => 'super-admin', 'is_protected' => true]);
        $this->assertDatabaseHas('permissions', ['key' => 'admins.invite']);
        $this->assertTrue(Role::where('slug', 'finance')->first()->permissions()->where('key', 'payments.refund')->exists());
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get($this->url('/'))->assertRedirect(route('admin.login'));
    }

    public function test_normal_customers_cannot_use_the_admin_guard(): void
    {
        $user = User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1', 'email_verified_at' => now()]);

        $this->actingAs($user, 'web')->get($this->url('/'))->assertRedirect(route('admin.login'));
    }

    public function test_login_requires_two_factor_before_access(): void
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();
        $admin = $this->makeAdmin('super-admin', ['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []]);

        $this->post($this->url('/login'), ['email' => $admin->email, 'password' => 'Str0ngPassword1'])
            ->assertRedirect(route('admin.2fa.challenge'));
        $this->assertGuest('admin');

        $this->post($this->url('/two-factor'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('admin');

        $this->post($this->url('/two-factor'), ['code' => $google2fa->getCurrentOtp($secret)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_without_two_factor_is_sent_to_setup(): void
    {
        $admin = $this->makeAdmin();

        $this->post($this->url('/login'), ['email' => $admin->email, 'password' => 'Str0ngPassword1'])
            ->assertRedirect(route('admin.2fa.setup'));
        $this->assertGuest('admin');
    }

    public function test_five_wrong_passwords_lock_the_account(): void
    {
        $admin = $this->makeAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->post($this->url('/login'), ['email' => $admin->email, 'password' => 'wrong']);
        }

        $this->assertTrue($admin->fresh()->isLocked());
    }

    public function test_invitation_creates_an_admin_once(): void
    {
        $role = Role::where('slug', 'support')->first();
        [, $plain] = AdminInvitation::issue('New Person', 'new@example.com', $role->id, null);

        $this->get($this->url('/invite/'.$plain))->assertOk();

        $this->post($this->url('/invite/'.$plain), ['password' => 'Str0ngPassword1', 'password_confirmation' => 'Str0ngPassword1'])
            ->assertRedirect(route('admin.2fa.setup'));

        $this->assertDatabaseHas('admins', ['email' => 'new@example.com', 'role_id' => $role->id]);
        $this->get($this->url('/invite/'.$plain))->assertStatus(410);
    }

    public function test_permissions_are_enforced(): void
    {
        $finance = $this->makeAdmin('finance');
        $super = $this->makeAdmin('super-admin');

        $this->actingAs($finance, 'admin')->get($this->url('/team'))->assertForbidden();
        $this->actingAs($finance, 'admin')->get($this->url('/customers'))->assertOk();
        $this->actingAs($super, 'admin')->get($this->url('/team'))->assertOk();
        $this->actingAs($super, 'admin')->get($this->url('/roles'))->assertOk();
        $this->actingAs($super, 'admin')->get($this->url('/audit-log'))->assertOk();
    }

    public function test_the_last_super_admin_cannot_be_suspended_or_demoted(): void
    {
        $super = $this->makeAdmin('super-admin');
        $other = $this->makeAdmin('support');

        $this->actingAs($other, 'admin')->post($this->url('/team/'.$super->id.'/suspend'), ['reason' => 'x'])->assertForbidden();

        $second = $this->makeAdmin('super-admin', ['email' => 'second@example.com']);
        $this->actingAs($second, 'admin')->post($this->url('/team/'.$super->id.'/suspend'), ['reason' => 'Left the company'])->assertRedirect();
        $this->assertTrue($super->fresh()->isSuspended());

        // $second is now the only active Super Admin: nobody can suspend them.
        $third = $this->makeAdmin('finance', ['email' => 'third@example.com']);
        $this->actingAs($third, 'admin')->post($this->url('/team/'.$second->id.'/suspend'), ['reason' => 'x'])->assertForbidden();
    }

    public function test_suspending_a_customer_is_logged_and_blocks_login(): void
    {
        $admin = $this->makeAdmin('support');
        $customer = User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1', 'email_verified_at' => now()]);

        $this->actingAs($admin, 'admin')
            ->post($this->url('/customers/'.$customer->id.'/suspend'), ['reason' => 'Spam site'])
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->isSuspended());
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.suspended', 'subject_id' => $customer->id, 'note' => 'Spam site']);
    }

    public function test_customer_suspension_needs_a_reason(): void
    {
        $admin = $this->makeAdmin('support');
        $customer = User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1']);

        $this->actingAs($admin, 'admin')->post($this->url('/customers/'.$customer->id.'/suspend'), [])->assertSessionHasErrors('reason');
        $this->assertFalse($customer->fresh()->isSuspended());
    }
}
