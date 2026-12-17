<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Rider\Pages\Auth\Login;
use App\Filament\Rider\Pages\MyDeliveries;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The rider app at /rider: a small, phone-first panel where delivery partners
 * see only their own orders and update them. Separate guard from the admin.
 */
class RiderPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('rider')
            ->path('rider')
            ->authGuard('rider')
            ->login(Login::class)
            ->brandName('Gifts of Loves · Rider')
            ->brandLogo(fn () => view('filament.brand', ['sub' => 'Rider']))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => Color::Rose,
                'gray' => Color::Stone,
                'danger' => Color::Red,
                'info' => Color::Indigo,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'violet' => Color::Violet,
                'sky' => Color::Sky,
                'gold' => Color::hex('#c8963e'),
            ])
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->topNavigation()
            ->maxContentWidth(MaxWidth::ThreeExtraLarge)
            ->spa()
            ->pages([MyDeliveries::class])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render(<<<'HTML'
                <meta name="theme-color" content="#9f1239">
                <link rel="preconnect" href="https://fonts.bunny.net">
                <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600,700&display=swap" rel="stylesheet">
            HTML))
            ->renderHook(PanelsRenderHook::BODY_START, fn () => request()->routeIs('filament.rider.auth.login')
                ? view('filament.auth.backdrop')
                : '')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
