<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Gradient initials avatars drawn as inline SVG.
 * No outside avatar service, so admin names never leave our server.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    private const GRADIENTS = [
        ['#e11d48', '#9f1239'],
        ['#db2777', '#831843'],
        ['#c8963e', '#92400e'],
        ['#7c3aed', '#4c1d95'],
        ['#0ea5e9', '#1e3a8a'],
        ['#059669', '#064e3b'],
    ];

    public function get(Model $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));
        $initials = collect(preg_split('/\s+/', $name))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: '♥';

        [$from, $to] = self::GRADIENTS[crc32($name) % count(self::GRADIENTS)];
        $initials = htmlspecialchars($initials, ENT_QUOTES);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
  <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$from}"/><stop offset="1" stop-color="{$to}"/></linearGradient></defs>
  <rect width="64" height="64" rx="32" fill="url(#g)"/>
  <circle cx="50" cy="14" r="10" fill="#fff" fill-opacity=".12"/>
  <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-family="Georgia, serif" font-size="26" font-weight="600" fill="#fff">{$initials}</text>
</svg>
SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
