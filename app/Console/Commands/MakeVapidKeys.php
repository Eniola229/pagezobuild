<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MakeVapidKeys extends Command
{
    protected $signature = 'pagezo:vapid';

    protected $description = 'Create the keys browser push needs. Paste the two lines into .env.';

    public function handle(): int
    {
        if (! class_exists(\Minishlink\WebPush\VAPID::class)) {
            $this->error('Run this first:  composer require minishlink/web-push');

            return self::FAILURE;
        }
        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        $this->line('Add these to your .env, then run php artisan config:clear');
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);

        return self::SUCCESS;
    }
}
