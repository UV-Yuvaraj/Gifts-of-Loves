<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The birthday email. SMS goes separately through SmsGateway (DLT template). */
class BirthdayWish extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $subject, public string $message, public ?string $coupon = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject)->greeting('🎂');

        foreach (preg_split('/\R+/', $this->message) as $line) {
            if (trim($line) !== '') {
                $mail->line($line);
            }
        }

        if ($this->coupon) {
            $mail->line("Your birthday treat: use code **{$this->coupon}** at checkout.");
        }

        return $mail
            ->action('Find a gift for yourself', url('/'))
            ->salutation(Setting::get('email_signoff'));
    }
}
