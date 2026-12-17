<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Admin-only routes outside Filament (photo previews, downloads) send guests to the admin login.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('admin', 'admin/*') => route('filament.admin.auth.login'),
            $request->is('rider', 'rider/*') => route('filament.rider.auth.login'),
            default => url('/login'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
