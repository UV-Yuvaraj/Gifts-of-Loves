@extends('layouts.shop')

@section('title', 'Check your email')
@section('inline_status', '1')

@section('content')
    <x-shop.auth-shell eyebrow="Almost there" title="Check your <em class='text-rose-600'>inbox</em>" quote="A little patience, a lot of love — that's how every gift is made.">
        <div class="-mt-4 mb-8 flex items-center gap-3 rounded-2xl bg-cream-100 px-4 py-3 text-sm">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-full bg-white shadow-card"><x-heroicon-o-envelope-open class="h-5 w-5 text-rose-500" /></span>
            <span class="min-w-0">We sent a code to <span class="block truncate font-semibold">{{ $email }}</span></span>
            <a href="{{ route('register') }}" class="ml-auto flex-none text-xs font-semibold text-rose-600 hover:underline">Change</a>
        </div>

        <form method="post" action="{{ route('verify') }}" class="space-y-6" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-shop.otp-input :dev-code="$devCode" />
            <button class="btn-primary btn-lg w-full" :disabled="busy">
                <span x-show="!busy" class="inline-flex items-center gap-2">Create my account <x-heroicon-m-sparkles class="h-5 w-5" /></span>
                <span x-show="busy" x-cloak>Checking…</span>
            </button>
        </form>

        @include('shop.auth.partials.resend', ['purpose' => 'signup', 'wait' => $wait])
    </x-shop.auth-shell>
@endsection
