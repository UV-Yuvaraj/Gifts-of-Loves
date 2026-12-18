@extends('layouts.shop')

@section('title', 'Complete payment')

@section('content')
    <div class="shell py-10 sm:py-16"
         x-data="{
            left: {{ max(0, (int) now()->diffInSeconds($holdUntil, false)) }},
            demoOpen: false,
            paying: false,
            dismissed: false,
            get clock() { const m = Math.floor(this.left / 60), s = this.left % 60; return m + ':' + String(s).padStart(2, '0') },
            init() {
                const t = setInterval(() => { if (this.left > 0) this.left--; else clearInterval(t) }, 1000);
                @if (! $expired && ! session('payment_error') && ($razorpay || $demo)) setTimeout(() => this.pay(), 700); @endif
            },
            pay() {
                @if ($razorpay)
                    if (typeof Razorpay === 'undefined') { this.dismissed = true; return; }
                    const options = @js($razorpay);
                    options.handler = (r) => {
                        this.paying = true;
                        this.$refs.pid.value = r.razorpay_payment_id;
                        this.$refs.oid.value = r.razorpay_order_id;
                        this.$refs.sig.value = r.razorpay_signature;
                        this.$refs.verify.submit();
                    };
                    options.modal = { ondismiss: () => { this.dismissed = true } };
                    const rzp = new Razorpay(options);
                    rzp.on('payment.failed', () => { this.dismissed = true });
                    rzp.open();
                @elseif ($demo)
                    this.demoOpen = true;
                @endif
            },
         }">

        <div class="mx-auto max-w-xl">
            @if ($expired)
                <div class="card p-8 text-center sm:p-12">
                    <div class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-cream-100 text-4xl">⌛</div>
                    <h1 class="mt-6 font-display text-3xl font-semibold">This payment window closed</h1>
                    <p class="mt-3 text-plum-900/65">Order {{ $order->order_number }} wasn't paid within 30 minutes, so we let the gifts go back on the shelf. Nothing was charged.</p>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('home') }}" class="btn-primary">Shop again</a>
                        <a href="{{ route('contact') }}" class="btn-ghost">Money was taken?</a>
                    </div>
                </div>
            @else
                <div class="card relative overflow-hidden">
                    <div class="relative isolate overflow-hidden bg-plum-900 px-8 pb-10 pt-8 text-center text-cream-50">
                        <div class="absolute -left-16 -top-16 -z-10 h-48 w-48 rounded-full bg-rose-500/40 blur-3xl"></div>
                        <div class="absolute -bottom-20 -right-10 -z-10 h-56 w-56 rounded-full bg-gold-500/25 blur-3xl"></div>
                        <p class="text-xs font-bold uppercase tracking-[0.3em] text-gold-300">Order {{ $order->order_number }}</p>
                        <p class="mt-4 text-sm text-cream-50/70">Amount to pay</p>
                        <p class="font-display text-5xl font-semibold">{{ inr($order->grand_total) }}</p>
                        <p class="mx-auto mt-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm" x-show="left > 0">
                            <x-heroicon-o-clock class="h-4 w-4 text-gold-300" /> Your gifts are held for <span class="font-mono font-bold tabular-nums text-gold-300" x-text="clock"></span>
                        </p>
                    </div>

                    <div class="p-8">
                        @if (session('payment_error') || $error)
                            <div class="mb-6 flex items-start gap-3 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-100">
                                <x-heroicon-s-exclamation-triangle class="mt-0.5 h-5 w-5 flex-none text-rose-500" /> {{ session('payment_error') ?? $error }}
                            </div>
                        @endif

                        <p x-show="dismissed" x-cloak class="mb-6 rounded-2xl bg-gold-100/70 px-4 py-3 text-center text-sm text-gold-700">
                            Payment not finished. No money was taken. You can try again below.
                        </p>

                        <ul class="space-y-3">
                            @foreach ($order->items as $item)
                                <li class="flex items-center gap-3 text-sm">
                                    <img src="{{ $item->image_url ?? asset('images/placeholder-gift.svg') }}" alt="" class="h-12 w-12 rounded-xl object-cover" @if ($loop->index >= 3) loading="lazy" decoding="async" @endif>
                                    <span class="flex-1 font-medium">{{ $item->product_name }} <span class="text-plum-900/45">× {{ $item->qty }}</span></span>
                                    <span class="font-semibold">{{ inr($item->line_total) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($razorpay || $demo)
                            <button type="button" @click="pay()" :disabled="paying" class="btn-primary btn-lg mt-8 w-full">
                                <span x-show="!paying" class="inline-flex items-center gap-2"><x-heroicon-m-lock-closed class="h-5 w-5" /> Pay {{ inr($order->grand_total, false) }}</span>
                                <span x-show="paying" x-cloak>Confirming your payment…</span>
                            </button>
                        @else
                            <p class="mt-8 rounded-2xl bg-cream-100 px-4 py-3 text-center text-sm text-plum-900/65">Online payment isn't switched on yet. Please contact us to complete this order.</p>
                        @endif
                        <p class="mt-4 flex items-center justify-center gap-1.5 text-xs text-plum-900/50"><x-heroicon-m-shield-check class="h-4 w-4 text-emerald-500" /> Secured by Razorpay · UPI · Cards · Net banking</p>
                    </div>
                </div>

                <form x-ref="verify" method="post" action="{{ route('checkout.verify', $order) }}" class="hidden">
                    @csrf
                    <input x-ref="pid" type="hidden" name="razorpay_payment_id">
                    <input x-ref="oid" type="hidden" name="razorpay_order_id">
                    <input x-ref="sig" type="hidden" name="razorpay_signature">
                </form>
            @endif
        </div>

        {{-- Demo payment sheet: only on a developer's computer without Razorpay keys --}}
        @if ($demo && ! $expired)
            <template x-teleport="body">
                <div x-show="demoOpen" x-cloak class="fixed inset-0 z-[80] grid place-items-end sm:place-items-center" role="dialog" aria-modal="true" aria-label="Demo payment" @keydown.escape.window="demoOpen = false; dismissed = true">
                    <div x-show="demoOpen" x-transition.opacity class="absolute inset-0 bg-plum-950/60 backdrop-blur-sm" @click="demoOpen = false; dismissed = true"></div>
                    <div x-show="demoOpen" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full sm:translate-y-6 sm:opacity-0" x-transition:leave="transition duration-200" x-transition:leave-end="translate-y-full sm:opacity-0"
                         class="relative w-full max-w-md overflow-hidden rounded-t-[2rem] bg-white shadow-2xl sm:rounded-[2rem]">
                        <div class="flex items-center justify-between bg-gradient-to-r from-plum-900 to-rose-800 px-6 py-5 text-white">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.25em] text-gold-300">Test payment</p>
                                <p class="font-display text-2xl font-semibold">{{ inr($order->grand_total) }}</p>
                            </div>
                            <button type="button" @click="demoOpen = false; dismissed = true" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Close"><x-heroicon-m-x-mark class="h-5 w-5" /></button>
                        </div>
                        <div class="p-6">
                            <p class="rounded-2xl border border-dashed border-gold-500/60 bg-gold-100/60 px-4 py-3 text-sm text-gold-700">
                                <span class="font-bold">No real money.</span> Razorpay keys aren't set on this computer, so this sheet stands in for the payment window. It never appears on the live site.
                            </p>
                            <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                                @foreach ([['UPI', 'bolt'], ['Card', 'credit-card'], ['Bank', 'building-library']] as $k => [$label, $icon])
                                    <div class="rounded-2xl p-3 {{ $k === 0 ? 'bg-rose-50 text-rose-700 ring-2 ring-rose-500' : 'bg-cream-100 text-plum-900/50' }}">
                                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="mx-auto h-6 w-6" />
                                        <span class="mt-1 block">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <form method="post" action="{{ route('checkout.demo', $order) }}" class="mt-6" @submit="paying = true">
                                @csrf
                                <button class="btn-primary btn-lg w-full" :disabled="paying">
                                    <span x-show="!paying">Pay {{ inr($order->grand_total, false) }} (test)</span>
                                    <span x-show="paying" x-cloak>Processing…</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>
@endsection

@if ($razorpay)
    @push('head')
        <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
    @endpush
@endif
