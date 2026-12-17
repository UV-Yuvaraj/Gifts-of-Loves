@extends('layouts.shop')

@section('title', 'Log in')
@section('inline_status', '1')

@section('content')
    <x-shop.auth-shell eyebrow="Welcome back" title="Log in to <em class='text-rose-600'>your</em> gifts" lead="Your cart, orders and saved addresses are waiting.">
        <form method="post" action="{{ route('login') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <div>
                <label for="login" class="field-label">Email or mobile</label>
                <div class="relative">
                    <x-heroicon-o-at-symbol class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-plum-900/35" />
                    <input id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" placeholder="you@example.com or 98765 43210"
                           class="input pl-12 @error('login') input-error @enderror">
                </div>
                @error('login') <p class="error">{{ $message }}</p> @enderror
            </div>

            <x-shop.password-input />

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex cursor-pointer items-center gap-2 text-plum-900/70">
                    <input type="checkbox" name="remember" value="1" checked class="h-4 w-4 rounded border-plum-900/20 text-rose-600 focus:ring-rose-500"> Keep me logged in
                </label>
                <a href="{{ route('password.request') }}" class="link">Forgot password?</a>
            </div>

            <button class="btn-primary btn-lg w-full" :disabled="busy">
                <span x-show="!busy" class="inline-flex items-center gap-2">Log in <x-heroicon-m-arrow-right class="h-5 w-5" /></span>
                <span x-show="busy" x-cloak class="inline-flex items-center gap-2"><svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg> Logging in…</span>
            </button>
        </form>

        <div class="my-8 flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.2em] text-plum-900/35">
            <span class="h-px flex-1 bg-plum-900/10"></span> New here? <span class="h-px flex-1 bg-plum-900/10"></span>
        </div>

        <a href="{{ route('register') }}" class="group flex items-center gap-4 rounded-3xl bg-cream-100 p-4 ring-1 ring-plum-900/5 transition hover:bg-white hover:shadow-lift">
            <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-gradient-to-br from-rose-500 to-plum-700 text-white shadow-glow"><x-heroicon-s-gift class="h-6 w-6" /></span>
            <span class="flex-1">
                <span class="block font-semibold">Create an account</span>
                <span class="block text-sm text-plum-900/60">Takes a minute. Your cart comes along.</span>
            </span>
            <x-heroicon-m-arrow-right class="h-5 w-5 text-plum-900/40 transition group-hover:translate-x-1 group-hover:text-rose-600" />
        </a>
    </x-shop.auth-shell>
@endsection
