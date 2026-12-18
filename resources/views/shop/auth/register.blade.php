@extends('layouts.shop')

@section('title', 'Create your account')
@section('inline_status', '1')

@section('content')
    <x-shop.auth-shell eyebrow="Join the family" title="Let's make <em class='text-rose-600'>someone</em> smile" lead="Create your account to check out, follow your orders and keep your addresses handy."
                       quote="The best gifts say “I remember” in a way nothing from a shelf can.">
        <form method="post" action="{{ route('register') }}" class="space-y-5" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <div>
                <label for="name" class="field-label">Your name</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="80" autofocus autocomplete="name" placeholder="Priya Sharma" class="input @error('name') input-error @enderror">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="field-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="120" autocomplete="email" placeholder="you@example.com" class="input @error('email') input-error @enderror">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="field-label">Mobile</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-plum-900/50">+91</span>
                        <input id="phone" name="phone" value="{{ old('phone') }}" required inputmode="numeric" maxlength="14" autocomplete="tel-national" placeholder="98765 43210" class="input pl-14 @error('phone') input-error @enderror">
                    </div>
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <x-shop.password-input autocomplete="new-password" :meter="true" />
            <x-shop.password-input name="password_confirmation" label="Type it again" autocomplete="new-password" />

            <div class="space-y-3 rounded-2xl bg-cream-100/70 p-4 text-sm">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="birthday_wishes" value="1" @checked(old('birthday_wishes', true)) class="mt-0.5 h-4 w-4 rounded border-plum-900/20 text-rose-600 focus:ring-rose-500">
                    <span class="text-plum-900/75">Send me a birthday surprise 🎂 <span class="text-plum-900/45">(you can add your birthday later)</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 h-4 w-4 rounded border-plum-900/20 text-rose-600 focus:ring-rose-500">
                    <span class="text-plum-900/75">I agree to the
                        <a href="{{ url('/page/terms') }}" class="link" target="_blank">terms</a> and
                        <a href="{{ url('/page/privacy') }}" class="link" target="_blank">privacy policy</a>.</span>
                </label>
                @error('terms') <p class="error">{{ $message }}</p> @enderror
            </div>

            <button class="btn-primary btn-lg w-full" :disabled="busy">
                <span x-show="!busy" class="inline-flex items-center gap-2">Send my code <x-heroicon-m-paper-airplane class="h-5 w-5" /></span>
                <span x-show="busy" x-cloak>Sending…</span>
            </button>
            <p class="text-center text-xs text-plum-900/50">We'll email a 6-digit code to confirm it's really you.</p>
        </form>

        <p class="mt-8 text-center text-sm text-plum-900/60">Already have an account? <a href="{{ route('login') }}" class="link">Log in</a></p>
    </x-shop.auth-shell>
@endsection
