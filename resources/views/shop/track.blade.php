@extends('layouts.shop')

@section('title', $order ? 'Order '.$order->order_number : 'Track your order')

@section('content')
    <div class="shell pt-8 sm:pt-12">
        @if (! $order)
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <p class="eyebrow">Where's my gift?</p>
                    <h1 class="mt-2 font-display text-5xl font-semibold leading-[1.05]">Track your <em class="text-rose-600">order</em></h1>
                    <p class="lead mt-4 max-w-md">Enter the order number from your confirmation email and the mobile number you ordered with. No login needed.</p>
                    <ul class="mt-8 space-y-3 text-sm text-plum-900/70">
                        @foreach (['Confirmed', 'Being made by hand', 'Shipped with tracking', 'At your door'] as $i => $step)
                            <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-white text-xs font-bold text-rose-600 shadow-card">{{ $i + 1 }}</span>{{ $step }}</li>
                        @endforeach
                    </ul>
                </div>
                <form method="get" action="{{ route('track') }}" class="relative overflow-hidden rounded-[2.25rem] bg-white p-8 shadow-lift sm:p-10">
                    <x-heroicon-s-truck class="pointer-events-none absolute -right-6 -top-6 h-36 w-36 text-rose-50" />
                    <div class="relative space-y-5">
                        <div>
                            <label for="order" class="field-label">Order number</label>
                            <input id="order" name="order" value="{{ request('order') }}" required maxlength="30" placeholder="GOL-2026-000123" class="input uppercase tracking-wide @error('order') input-error @enderror">
                            @error('order') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="field-label">Mobile number</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-plum-900/50">+91</span>
                                <input id="phone" name="phone" value="{{ request('phone') }}" required inputmode="numeric" maxlength="14" autocomplete="tel-national" placeholder="98765 43210" class="input pl-14 @error('phone') input-error @enderror">
                            </div>
                            @error('phone') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <button class="btn-primary btn-lg w-full"><x-heroicon-m-magnifying-glass class="h-5 w-5" /> Find my order</button>
                        @if (Route::has('login'))
                            <p class="text-center text-xs text-plum-900/50">Have an account? <a href="{{ route('login') }}" class="link">Log in</a> to see all your orders.</p>
                        @endif
                    </div>
                </form>
            </div>
        @else
            @include('shop.partials.order-tracking', ['order' => $order])
            <p class="mt-8 text-center text-sm"><a href="{{ route('track') }}" class="link">Track another order</a></p>
        @endif
    </div>
@endsection
