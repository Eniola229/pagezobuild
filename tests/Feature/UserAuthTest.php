<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthTest extends TestCase
{
    use RefreshDatabase;

    private function url(string $path): string
    {
        return 'http://pagezo.test'.$path;
    }

    public function test_a_person_can_register_and_must_confirm_email(): void
    {
        $response = $this->post($this->url('/register'), [
            'name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'password' => 'Str0ngPassword1',
            'password_confirmation' => 'Str0ngPassword1',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
        $this->assertAuthenticated('web');

        $this->get($this->url('/app'))->assertRedirect(route('verification.notice'));
    }

    public function test_terms_must_be_accepted(): void
    {
        $this->post($this->url('/register'), [
            'name' => 'Ada', 'email' => 'ada@example.com',
            'password' => 'Str0ngPassword1', 'password_confirmation' => 'Str0ngPassword1',
        ])->assertSessionHasErrors('terms');
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1']);

        $this->post($this->url('/login'), ['email' => 'ada@example.com', 'password' => 'nope'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_verified_user_reaches_the_dashboard(): void
    {
        $user = User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1', 'email_verified_at' => now()]);

        $this->actingAs($user, 'web')->get($this->url('/app'))->assertOk();
    }

    public function test_suspended_user_cannot_log_in_and_sees_the_reason(): void
    {
        User::create([
            'name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'Str0ngPassword1',
            'status' => 'suspended', 'suspension_reason' => 'Chargeback abuse',
        ]);

        $response = $this->post($this->url('/login'), ['email' => 'ada@example.com', 'password' => 'Str0ngPassword1']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Chargeback abuse', session('errors')->first('email'));
        $this->assertGuest('web');
    }

    public function test_admin_pages_are_not_reachable_on_the_user_host(): void
    {
        $this->get($this->url('/team'))->assertNotFound();
    }
}
