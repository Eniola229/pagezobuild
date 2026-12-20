<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\AdminInvitation;
use App\Models\Role;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'pagezo:make-super-admin {email} {name}';

    protected $description = 'Creates a 72-hour invite link for the first Super Admin';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $role = Role::where('slug', 'super-admin')->first();

        if (! $role) {
            $this->error('Roles are missing. Run: php artisan db:seed');

            return self::FAILURE;
        }

        if (Admin::where('email', $email)->exists()) {
            $this->error('An admin with this email already exists.');

            return self::FAILURE;
        }

        [, $plain] = AdminInvitation::issue($this->argument('name'), $email, $role->id, null);

        $this->info('Open this link in your browser to set a password and turn on 2FA. It works once, for 72 hours:');
        $this->line('');
        $this->line(config('pagezo.scheme').'://'.config('pagezo.admin_host').'/invite/'.$plain);

        return self::SUCCESS;
    }
}
