<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Notifications\OtpCodeMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * One-time codes for sign-up and password reset (ARCHITECTURE.md §7.1).
 * Codes are 6 digits, stored only as a hash, valid 10 minutes, 5 tries each,
 * and a new one can be asked for once a minute.
 */
class OtpService
{
    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    /** Sends a fresh code by email and returns it (the caller must never show it in production). */
    public function send(string $email, string $purpose, ?string $name = null): string
    {
        $email = strtolower(trim($email));
        $wait = $this->secondsUntilResend($email, $purpose);

        if ($wait > 0) {
            throw new RuntimeException("Please wait {$wait} seconds before asking for a new code.");
        }

        // Only the newest code works.
        OtpCode::where('identifier', $email)->where('purpose', $purpose)->whereNull('used_at')->update(['used_at' => now()]);

        $code = (string) random_int(100000, 999999);

        OtpCode::create([
            'identifier' => $email,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTES),
        ]);

        Notification::route('mail', $email)->notify(new OtpCodeMail($code, $purpose, $name));

        return $code;
    }

    /** True when the code is right. Wrong codes count towards the limit. */
    public function verify(string $email, string $purpose, string $code): bool
    {
        $otp = OtpCode::where('identifier', strtolower(trim($email)))
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw new RuntimeException('That code has expired. Tap “Send a new code”.');
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            throw new RuntimeException('Too many wrong tries. Tap “Send a new code”.');
        }

        if (! Hash::check(preg_replace('/\D/', '', $code), $otp->code_hash)) {
            $otp->increment('attempts');
            $left = self::MAX_ATTEMPTS - $otp->attempts;

            throw new RuntimeException($left > 0 ? "That code isn’t right. {$left} ".str('try')->plural($left).' left.' : 'Too many wrong tries. Tap “Send a new code”.');
        }

        $otp->update(['used_at' => now()]);

        return true;
    }

    public function secondsUntilResend(string $email, string $purpose): int
    {
        $last = OtpCode::where('identifier', strtolower(trim($email)))->where('purpose', $purpose)->latest('id')->first();

        if (! $last) {
            return 0;
        }

        return max(0, self::RESEND_SECONDS - (int) $last->created_at->diffInSeconds(now()));
    }
}
