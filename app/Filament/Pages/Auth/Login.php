<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    public function mount(): void
    {
        parent::mount();

        // Convenience while developing: prefill the seeded super admin.
        if (app()->isLocal()) {
            $this->form->fill([
                'email' => config('shop.admin.email'),
                'remember' => true,
            ]);
        }
    }

    public function getTitle(): string|Htmlable
    {
        return 'Sign in · Gifts of Loves Studio';
    }

    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="gol-login-heading">Welcome back<span class="gol-heart">♥</span></span>');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Sign in to the studio where every gift begins.';
    }
}
