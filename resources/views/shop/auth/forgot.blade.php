@extends('layouts.shop')

@section('title', 'Forgot password')
@section('inline_status', '1')

@section('content')
    <x-shop.auth-shell eyebrow="No worries" title="Forgot your <em class='text-rose-600'>password?</em>" lead="Enter the email on your account and we'll send a code to set a new one.">
        <form method="post" action="{{ route('password.request') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <div>
                <label for="email" class="field-label">Email</label>
                <div class="relative">
                    <x-heroicon-o-envelope class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-plum-900/35" />
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com" class="input pl-12 @error('email') input-error @enderror">
                </div>
                @error('email') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary btn-lg w-full" :disabled="busy">
                <span x-show="!busy" class="inline-flex items-center gap-2">Send me a code <x-heroicon-m-paper-airplane class="h-5 w-5" /></span>
                <span x-show="busy" x-cloak>Sending…</span>
            </button>
        </form>
        <p class="mt-8 text-center text-sm text-plum-900/60">Remembered it? <a href="{{ route('login') }}" class="link">Log in</a></p>
    </x-shop.auth-shell>
@endsection
