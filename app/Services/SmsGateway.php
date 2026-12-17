<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SMS through MSG91's Flow API. Indian rules (DLT) allow only pre-approved
 * templates, so we send a template id plus its variables, not free text.
 * Keys live only in .env. With no key, nothing is sent and the call returns false.
 */
class SmsGateway
{
    public static function isConfigured(): bool
    {
        return filled(config('services.msg91.auth_key'));
    }

    /** @param array<string, string> $variables */
    public function sendTemplate(string $phone, ?string $templateId, array $variables = []): bool
    {
        $mobile = $this->normalise($phone);

        if (! static::isConfigured() || blank($templateId) || ! $mobile) {
            return false;
        }

        try {
            $response = Http::withHeaders(['authkey' => config('services.msg91.auth_key')])
                ->acceptJson()
                ->timeout(10)
                ->post('https://control.msg91.com/api/v5/flow', [
                    'template_id' => $templateId,
                    'short_url' => '0',
                    'recipients' => [['mobiles' => $mobile, ...$variables]],
                ]);

            if ($response->failed()) {
                Log::warning('MSG91 SMS failed', ['status' => $response->status(), 'body' => $response->body()]);
            }

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('MSG91 SMS error: '.$e->getMessage());

            return false;
        }
    }

    /** "98765 43210" / "+91 98765-43210" → "919876543210" */
    public function normalise(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return $digits;
        }

        return null;
    }
}
