<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch typos in attribute names while developing.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Remember when each admin last signed in.
        Event::listen(Login::class, function (Login $event) {
            if ($event->guard === 'admin' && $event->user instanceof Admin) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
