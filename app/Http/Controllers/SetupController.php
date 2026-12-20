<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AdminInvitation;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * First-run setup page for cPanel (no terminal, no install folder). It lives at /setup on the main domain,
 * needs SETUP_KEY from .env, uses no session or database until it has migrated, and locks itself for good
 * once the first Super Admin invitation exists.
 */
class SetupController extends Controller
{
    private function lockFile(): string
    {
        return storage_path('app/installed.lock');
    }

    private function guard(Request $request, bool $post = false): void
    {
        abort_if(is_file($this->lockFile()), 404);
        try {
            abort_if(Admin::query()->exists() || AdminInvitation::query()->exists(), 404);
        } catch (\Throwable) {
            // Tables do not exist yet: that is exactly the state setup is for.
        }

        $key = (string) env('SETUP_KEY');
        abort_unless($key !== '', 403, 'Add SETUP_KEY=choose-a-long-secret to your .env file, then reload this page.');

        if ($post) {
            abort_unless(hash_equals($this->token(), (string) $request->input('_t')), 419);
            abort_unless(hash_equals($key, (string) $request->input('setup_key')), 403, 'That setup key is not right.');
        }
    }

    private function token(): string
    {
        return hash_hmac('sha256', 'pagezo-setup', (string) config('app.key'));
    }

    public function show(Request $request)
    {
        $this->guard($request);

        return view('setup.index', ['checks' => $this->checks(), 'token' => $this->token(), 'step' => 1, 'key' => '']);
    }

    /** Step 2: create the tables and the starting data. */
    public function run(Request $request)
    {
        $this->guard($request, true);
        @set_time_limit(600);

        $checks = $this->checks();
        if (collect($checks)->where('ok', false)->where('must', true)->isNotEmpty()) {
            return view('setup.index', ['checks' => $checks, 'token' => $this->token(), 'step' => 1, 'key' => '', 'error' => 'Fix the red items first, then try again.']);
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            $log = trim(Artisan::output());
            Artisan::call('db:seed', ['--force' => true]);
            $log .= "\n".trim(Artisan::output());
        } catch (\Throwable $e) {
            return view('setup.index', ['checks' => $checks, 'token' => $this->token(), 'step' => 1, 'key' => '', 'error' => 'Setup stopped: '.$e->getMessage()]);
        }

        return view('setup.index', ['checks' => [], 'token' => $this->token(), 'step' => 2, 'key' => (string) $request->input('setup_key'), 'log' => $log]);
    }

    /** Step 3: the first Super Admin. They finish with a one-time link (password and 2FA). */
    public function admin(Request $request)
    {
        $this->guard($request, true);
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), ['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190']]);
        if ($v->fails()) {
            return view('setup.index', ['checks' => [], 'token' => $this->token(), 'step' => 2, 'key' => (string) $request->input('setup_key'), 'log' => '', 'error' => $v->errors()->first()]);
        }
        $data = $v->validated();

        $role = Role::where('slug', 'super-admin')->first();
        abort_unless($role, 422, 'Setup data is missing. Go back to step 1.');

        [, $plain] = AdminInvitation::issue($data['name'], strtolower($data['email']), $role->id, null);
        @file_put_contents($this->lockFile(), now()->toIso8601String());

        return redirect()->away(config('pagezo.scheme').'://'.config('pagezo.admin_host').'/invite/'.$plain);
    }

    /** @return array<int, array{label:string, ok:bool, must:bool, detail:string}> */
    private function checks(): array
    {
        $c = [];
        $add = function (string $label, bool $ok, string $detail, bool $must = true) use (&$c) {
            $c[] = ['label' => $label, 'ok' => $ok, 'must' => $must, 'detail' => $detail];
        };

        $add('PHP 8.2 or newer', version_compare(PHP_VERSION, '8.2.0', '>='), 'Running '.PHP_VERSION);
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo'] as $e) {
            $add('PHP extension '.$e, extension_loaded($e), extension_loaded($e) ? 'Loaded' : 'Enable it in cPanel, Select PHP Version');
        }
        foreach (['gd', 'zip', 'bcmath', 'intl'] as $e) {
            $add('PHP extension '.$e, extension_loaded($e), extension_loaded($e) ? 'Loaded' : 'Recommended', false);
        }
        $add('APP_KEY is set', filled(config('app.key')), 'Run key:generate or paste a key in .env');
        foreach (['storage/logs', 'storage/framework/cache', 'storage/framework/views', 'bootstrap/cache'] as $d) {
            $add('Writable: '.$d, is_writable(base_path($d)), is_writable(base_path($d)) ? 'Yes' : 'Set the folder permission to 755 or 775');
        }
        try {
            DB::select('select 1');
            $add('Database connection', true, 'Connected');
        } catch (\Throwable $e) {
            $add('Database connection', false, 'Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env');
        }
        $add('Domains set', filled(config('pagezo.primary_domain')) && filled(config('pagezo.admin_host')), 'PRIMARY_DOMAIN and ADMIN_HOST in .env');

        return $c;
    }
}
