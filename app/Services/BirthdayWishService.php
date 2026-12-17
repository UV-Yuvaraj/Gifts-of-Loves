<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\BirthdayWish;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Sends the automatic birthday wish (email, SMS or both, from Settings → Birthdays).
 * Each customer gets at most one wish a year: last_birthday_wish_year remembers it.
 */
class BirthdayWishService
{
    public function __construct(protected SmsGateway $sms) {}

    /** Customers whose birthday is on this date (29 Feb birthdays are wished on 28 Feb in other years). */
    public function birthdaysOn(Carbon $date): Builder
    {
        $days = [$date->format('m-d')];

        if ($date->format('m-d') === '02-28' && ! $date->isLeapYear()) {
            $days[] = '02-29';
        }

        return User::query()
            ->whereNotNull('date_of_birth')
            ->where('birthday_wishes', true)
            ->where('status', '!=', UserStatus::Blocked->value)
            ->where(function (Builder $query) use ($days) {
                foreach ($days as $day) {
                    [$month, $dayOfMonth] = explode('-', $day);
                    $query->orWhere(fn (Builder $query) => $query
                        ->whereMonth('date_of_birth', $month)
                        ->whereDay('date_of_birth', $dayOfMonth));
                }
            });
    }

    /** @return array{sent: int, skipped: int} */
    public function sendForToday(?Carbon $today = null): array
    {
        $today ??= now();
        $sent = 0;
        $skipped = 0;

        if (! Setting::bool('birthday_wishes_enabled')) {
            return compact('sent', 'skipped');
        }

        $this->birthdaysOn($today)
            ->where(fn (Builder $query) => $query->whereNull('last_birthday_wish_year')->orWhere('last_birthday_wish_year', '<', $today->year))
            ->each(function (User $user) use ($today, &$sent, &$skipped) {
                $this->send($user, $today->year) ? $sent++ : $skipped++;
            });

        return compact('sent', 'skipped');
    }

    /** Send one wish now. Returns true if anything went out. */
    public function send(User $user, ?int $year = null): bool
    {
        $channel = Setting::get('birthday_channel', 'email');
        $coupon = Setting::get('birthday_coupon') ?: null;
        $firstName = str($user->name)->before(' ')->toString() ?: 'there';

        $fill = fn (string $text) => strtr($text, [
            '{name}' => $firstName,
            '{store}' => Setting::get('store_name'),
            '{coupon}' => $coupon ?? '',
        ]);

        $done = false;

        if (in_array($channel, ['email', 'both'], true) && filled($user->email)) {
            $user->notify(new BirthdayWish($fill(Setting::get('birthday_subject')), $fill(Setting::get('birthday_message')), $coupon));
            $done = true;
        }

        if (in_array($channel, ['sms', 'both'], true) && filled($user->phone)) {
            $done = $this->sms->sendTemplate($user->phone, config('services.msg91.birthday_template_id'), [
                'name' => $firstName,
                'coupon' => $coupon ?? '',
            ]) || $done;
        }

        if ($done) {
            $user->forceFill(['last_birthday_wish_year' => $year ?? now()->year])->saveQuietly();
        }

        return $done;
    }
}
