<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteCustomer;
use App\Support\SiteResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Student accounts on the seller site (site_customers guard 'site').
 * The auth config for this guard is registered in AppServiceProvider, so no
 * config/auth.php edit is needed.
 */
class StudentAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        return response($this->shell($site, 'Sign in', $this->form($site, 'login')), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function login(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $customer = SiteCustomer::where('site_id', $site->id)->where('email', strtolower($data['email']))->first();

        if (! $customer || ! Hash::check($data['password'], $customer->password)) {
            return response($this->shell($site, 'Sign in', $this->form($site, 'login', 'That email or password is not right.')), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        Auth::guard('site')->login($customer, $request->boolean('remember'));
        $customer->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        return redirect()->to('/learn');
    }

    public function showRegister(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        return response($this->shell($site, 'Create account', $this->form($site, 'register')), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function register(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $exists = SiteCustomer::where('site_id', $site->id)->where('email', strtolower($data['email']))->exists();
        if ($exists) {
            return response($this->shell($site, 'Create account', $this->form($site, 'register', 'That email already has an account. Sign in instead.')), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        $customer = SiteCustomer::create([
            'site_id' => $site->id, 'name' => $data['name'],
            'email' => strtolower($data['email']), 'password' => $data['password'],
        ]);

        Auth::guard('site')->login($customer);
        $request->session()->regenerate();

        return redirect()->to('/learn');
    }

    public function logout(Request $request)
    {
        Auth::guard('site')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $site = SiteResolver::fromRequest($request);

        return redirect()->to($site ? '/' : '/');
    }

    private function form(Site $site, string $mode, ?string $error = null): string
    {
        $err = $error ? '<p class="pz-checkout-msg">'.e($error).'</p>' : '';
        $fields = $mode === 'register'
            ? '<label>Your name<input class="pz-input" name="name" required maxlength="190"></label>'
            : '';
        $alt = $mode === 'register'
            ? '<p class="pz-small">Already have an account? <a href="/login">Sign in</a></p>'
            : '<p class="pz-small">New here? <a href="/register">Create an account</a></p>';

        return '<div class="pz-page pz-page-narrow"><h1>'.($mode === 'register' ? 'Create your account' : 'Sign in').'</h1>'
            .$err.'<form method="POST" action="/'.($mode === 'register' ? 'register' : 'login').'">'
            .$fields.'<label>Email<input class="pz-input" type="email" name="email" required maxlength="190"></label>'
            .'<label>Password<input class="pz-input" type="password" name="password" required minlength="8"></label>'
            .'<button class="pb-btn" type="submit">'.($mode === 'register' ? 'Create account' : 'Sign in').'</button>'
            .'</form>'.$alt.'</div>';
    }

    private function shell(Site $site, string $title, string $body): string
    {
        return \App\Services\Sites\SiteRenderer::shell($site, $title, '', $body);
    }
}
