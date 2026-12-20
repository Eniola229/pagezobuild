<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\R2Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * System health, cron-by-URL and the Updates screen. Built for cPanel: nothing here needs a terminal.
 */
class SystemController extends Controller
{
    public function health()
    {
        $this->authorize('system.view');

        return view('admin.system.health', ['checks' => $this->checks(), 'cronUrl' => $this->cronUrl(), 'beat' => Setting::get('cron.heartbeat')]);
    }

    public function updates()
    {
        $this->authorize('system.view');

        return view('admin.system.updates', [
            'version' => config('pagezo.version', '1.0.0'),
            'pending' => $this->pendingMigrations(),
            'last' => Setting::get('system.last_update'),
        ]);
    }

    /** Apply an update after new files were uploaded: migrations, then clear caches. */
    public function apply(Request $request)
    {
        $this->authorize('system.manage');
        $log = [];

        try {
            Artisan::call('migrate', ['--force' => true]);
            $log[] = trim(Artisan::output()) ?: 'Migrations: nothing to run.';
        } catch (\Throwable $e) {
            $log[] = 'Migration failed: '.$e->getMessage();
        }

        foreach (['optimize:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
                $log[] = trim(Artisan::output());
            } catch (\Throwable $e) {
                $log[] = $cmd.' failed: '.$e->getMessage();
            }
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
            $log[] = 'PHP opcache cleared.';
        }

        $text = now()->toDateTimeString()."\n".implode("\n", array_filter($log));
        Setting::set('system.last_update', $text);
        AuditLogger::log('system.update_applied');

        return redirect()->route('admin.system.updates')->with('status', 'Update applied. See the log below.');
    }

    public function clearCache()
    {
        $this->authorize('system.manage');
        Artisan::call('optimize:clear');
        AuditLogger::log('system.cache_cleared');

        return back()->with('status', 'Caches cleared.');
    }

    public function newCronToken()
    {
        $this->authorize('system.manage');
        Setting::set('system.cron_token', Str::random(40));
        AuditLogger::log('system.cron_token_reset');

        return back()->with('status', 'New cron address created. Update your cron job with it.');
    }

    /** Public, token-protected: lets a cPanel "wget" cron (or an uptime pinger) run the scheduler and queue. */
    public function cron(Request $request, string $token)
    {
        $saved = (string) Setting::get('system.cron_token');
        abort_unless($saved !== '' && hash_equals($saved, $token), 404);

        $out = [];
        try {
            Artisan::call('schedule:run');
            $out[] = trim(Artisan::output());
            Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 45, '--tries' => 3]);
            $out[] = trim(Artisan::output());
        } catch (\Throwable $e) {
            report($e);

            return response('error', 500);
        }
        Setting::set('cron.heartbeat', now()->toIso8601String());

        return response('ok', 200);
    }

    private function cronUrl(): string
    {
        $token = (string) Setting::get('system.cron_token');
        if ($token === '') {
            $token = Str::random(40);
            Setting::set('system.cron_token', $token);
        }

        return \App\Support\Hosts::primaryUrl('_cron/'.$token);
    }

    private function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles($migrator->paths() + [database_path('migrations')]);
            $ran = $migrator->getRepository()->repositoryExists() ? $migrator->getRepository()->getRan() : [];

            return array_values(array_diff(array_keys($files), $ran));
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array{label:string, ok:bool, level:string, detail:string}> */
    private function checks(): array
    {
        $c = [];
        $add = function (string $label, bool $ok, string $detail, string $level = 'error') use (&$c) {
            $c[] = ['label' => $label, 'ok' => $ok, 'level' => $ok ? 'ok' : $level, 'detail' => $detail];
        };

        $add('PHP version', version_compare(PHP_VERSION, '8.2.0', '>='), 'Running '.PHP_VERSION.'. Laravel 12 needs 8.2 or newer.');
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd', 'zip', 'bcmath', 'intl'] as $ext) {
            $add('PHP extension '.$ext, extension_loaded($ext), extension_loaded($ext) ? 'Loaded.' : 'Missing. Enable it in cPanel, Select PHP Version.', in_array($ext, ['gd', 'intl', 'zip', 'bcmath'], true) ? 'warn' : 'error');
        }

        try {
            DB::select('select 1');
            $add('Database', true, 'Connected to '.config('database.default').'.');
        } catch (\Throwable $e) {
            $add('Database', false, 'Cannot connect: '.Str::limit($e->getMessage(), 120));
        }

        $pending = count($this->pendingMigrations());
        $add('Database is up to date', $pending === 0, $pending === 0 ? 'No pending migrations.' : $pending.' migration(s) waiting. Open Updates and press Apply update.', 'warn');

        foreach (['storage/logs', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'bootstrap/cache'] as $dir) {
            $add('Writable: '.$dir, is_writable(base_path($dir)), is_writable(base_path($dir)) ? 'Yes.' : 'Not writable. Set the folder permission to 755 or 775.');
        }

        $beat = Setting::get('cron.heartbeat');
        $fresh = $beat && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($beat)) < 10;
        $add('Cron is running', (bool) $fresh, $beat ? 'Last run '.\Illuminate\Support\Carbon::parse($beat)->diffForHumans().'.' : 'Never ran. Add the cron job (see below).', 'warn');

        $failed = 0;
        try {
            $failed = DB::table('failed_jobs')->count();
        } catch (\Throwable) {
        }
        $add('Failed background jobs', $failed === 0, $failed === 0 ? 'None.' : $failed.' failed job(s). Check storage/logs/laravel.log.', 'warn');

        $add('Cloudflare R2 storage', app(R2Storage::class)->configured(), app(R2Storage::class)->configured() ? 'Configured.' : 'R2 keys are not set in .env. Uploads will not work.', 'warn');
        $add('Email (Brevo)', filled(config('services.brevo.key') ?? env('BREVO_API_KEY')), 'Needed for receipts, support emails and reminders.', 'warn');
        $add('Bachs billing key', filled(config('billing.bachs.secret_key') ?? env('BACHS_SECRET_KEY')), 'Needed to charge subscriptions.', 'warn');
        $add('Debug mode is off', ! config('app.debug'), config('app.debug') ? 'APP_DEBUG is true. Set it to false on the live site.' : 'Off.');
        $add('Queue driver', true, 'Using "'.config('queue.default').'". '.(config('queue.default') === 'sync' ? 'Jobs run instantly inside the request.' : 'The cron job processes the queue.'), 'warn');

        return $c;
    }
}
