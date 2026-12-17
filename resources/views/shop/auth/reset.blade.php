@extends('layouts.shop')

@section('title', 'Set a new password')
@section('inline_status', '1')

@section('content')
    <x-shop.auth-shell eyebrow="Fresh start" title="Set a new <em class='text-rose-600'>password</em>">
        <div class="-mt-4 mb-8 flex items-center gap-3 rounded-2xl bg-cream-100 px-4 py-3 text-sm">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-full bg-white shadow-card"><x-heroicon-o-key class="h-5 w-5 text-rose-500" /></span>
            <span class="min-w-0">Code sent to <span class="block truncate font-semibold">{{ $email }}</span></span>
            <a href="{{ route('password.request') }}" class="ml-auto flex-none text-xs font-semibold text-rose-600 hover:underline">Change</a>
        </div>

        <form method="post" action="{{ route('password.reset') }}" class="space-y-6" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-shop.otp-input :dev-code="$devCode" :auto-submit="false" />
            <x-shop.password-input label="New password" autocomplete="new-password" :meter="true" />
            <x-shop.password-input name="password_confirmation" label="Type it again" autocomplete="new-password" />
            <button class="btn-primary btn-lg w-full" :disabled="busy">
                <span x-show="!busy" class="inline-flex items-center gap-2">Save &amp; log in <x-heroicon-m-lock-closed class="h-5 w-5" /></span>
                <span x-show="busy" x-cloak>Saving…</span>
            </button>
        </form>

        @include('shop.auth.partials.resend', ['purpose' => 'reset', 'wait' => $wait])
    </x-shop.auth-shell>
@endsection
