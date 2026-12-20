<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class AdminResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $url = config('pagezo.scheme').'://'.config('pagezo.admin_host').'/reset-password/'.$this->token.'?email='.urlencode($notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Reset your admin password')
            ->line('We received a request to reset the password of your admin account.')
            ->action('Choose a new password', $url)
            ->line('This link works for 30 minutes. If you did not ask for it, you can ignore this email.');
    }
}
