@extends('layouts.shop')

@section('title', 'Contact us')

@section('content')
    <div class="shell pt-10 sm:pt-16">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="eyebrow">Say hello</p>
                <h1 class="mt-2 font-display text-5xl font-semibold leading-[1.05]">We'd love to <em class="text-rose-600">hear from you</em></h1>
                <p class="lead mt-5">A question about a gift, help with wording, a bulk order for your team or a custom idea. Write to us; a real person replies within a day.</p>

                <div class="mt-8 space-y-3">
                    @if ($store['whatsapp'])
                        <a href="https://wa.me/{{ $store['whatsapp'] }}" target="_blank" rel="noopener" class="flex items-center gap-4 rounded-3xl bg-[#25d366]/10 p-5 ring-1 ring-[#25d366]/30 transition hover:bg-[#25d366]/15">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-[#25d366] text-white"><x-heroicon-s-chat-bubble-oval-left class="h-6 w-6" /></span>
                            <span><span class="block font-semibold">WhatsApp us</span><span class="text-sm text-plum-900/60">Fastest reply, usually within an hour</span></span>
                        </a>
                    @endif
                    @if ($store['email'])
                        <a href="mailto:{{ $store['email'] }}" class="flex items-center gap-4 rounded-3xl bg-white p-5 shadow-card transition hover:shadow-lift">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-rose-50 text-rose-600"><x-heroicon-o-envelope class="h-6 w-6" /></span>
                            <span><span class="block font-semibold">{{ $store['email'] }}</span><span class="text-sm text-plum-900/60">For orders, bulk & custom requests</span></span>
                        </a>
                    @endif
                    @if ($store['phone'])
                        <a href="tel:{{ $store['phone'] }}" class="flex items-center gap-4 rounded-3xl bg-white p-5 shadow-card transition hover:shadow-lift">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-gold-100 text-gold-700"><x-heroicon-o-phone class="h-6 w-6" /></span>
                            <span><span class="block font-semibold">{{ $store['phone'] }}</span><span class="text-sm text-plum-900/60">Mon–Sat, 10 AM – 7 PM</span></span>
                        </a>
                    @endif
                </div>
            </div>

            <form method="post" action="{{ route('contact.send') }}" class="relative overflow-hidden rounded-[2.25rem] bg-white p-7 shadow-lift sm:p-10 lg:col-span-7">
                @csrf
                <span class="pointer-events-none absolute -right-4 -top-2 rotate-12 font-script text-6xl text-rose-100">Hello!</span>
                <div class="relative grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="c-name" class="field-label">Your name</label>
                        <input id="c-name" name="name" value="{{ old('name', auth('web')->user()?->name) }}" required maxlength="80" autocomplete="name" class="input @error('name') input-error @enderror">
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="c-email" class="field-label">Email</label>
                        <input id="c-email" name="email" type="email" value="{{ old('email', auth('web')->user()?->email) }}" required maxlength="120" autocomplete="email" class="input @error('email') input-error @enderror">
                        @error('email') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="c-phone" class="field-label">Mobile <span class="font-normal text-plum-900/45">(optional)</span></label>
                        <input id="c-phone" name="phone" inputmode="numeric" maxlength="14" autocomplete="tel-national" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror">
                        @error('phone') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="c-order" class="field-label">Order number <span class="font-normal text-plum-900/45">(if any)</span></label>
                        <input id="c-order" name="order_number" value="{{ old('order_number') }}" maxlength="30" autocomplete="off" placeholder="GOL-2026-…" class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="c-message" class="field-label">Message</label>
                        <textarea id="c-message" name="message" rows="5" required minlength="10" maxlength="2000" class="input resize-none @error('message') input-error @enderror" placeholder="Tell us how we can help…">{{ old('message') }}</textarea>
                        @error('message') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <div class="sm:col-span-2">
                        <button class="btn-primary btn-lg w-full sm:w-auto"><x-heroicon-m-paper-airplane class="h-5 w-5" /> Send message</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
