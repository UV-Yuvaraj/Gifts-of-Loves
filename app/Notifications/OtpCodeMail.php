<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The 6-digit code email. Sent straight away (not queued): the customer is waiting for it. */
class OtpCodeMail extends Notification
{
    use Queueable;

    public function __construct(public string $code, public string $purpose, public ?string $name = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = Setting::get('store_name', config('app.name'));
        $reset = $this->purpose === 'reset';

        return (new MailMessage)
            ->subject($reset ? "Your {$store} password reset code: {$this->code}" : "Your {$store} code: {$this->code}")
            ->greeting('Hi '.($this->name ? str($this->name)->before(' ') : 'there').',')
            ->line($reset ? 'Use this code to set a new password:' : 'Use this code to finish creating your account:')
            ->line('**'.implode(' ', str_split($this->code, 3)).'**')
            ->line('It works for 10 minutes. If you didn’t ask for it, you can ignore this email.')
            ->salutation(Setting::get('email_signoff') ?: "With love, {$store}");
    }
}
