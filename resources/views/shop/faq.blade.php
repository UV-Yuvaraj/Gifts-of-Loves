@extends('layouts.shop')

@section('title', 'Frequently asked questions')

@section('content')
    <div class="shell max-w-5xl pt-10 sm:pt-16" x-data="{ q: '', open: null }">
        <header class="text-center">
            <p class="eyebrow">Help centre</p>
            <h1 class="mt-2 font-display text-4xl font-semibold sm:text-6xl">How can we <em class="text-rose-600">help?</em></h1>
            <div class="mx-auto mt-8 flex max-w-xl items-center gap-2 rounded-full bg-white p-2 shadow-lift">
                <x-heroicon-o-magnifying-glass class="ml-3 h-5 w-5 text-plum-900/40" />
                <label for="faq-q" class="sr-only">Search questions</label>
                <input id="faq-q" x-model="q" placeholder="Search: delivery, photos, refund…" class="min-w-0 flex-1 border-0 bg-transparent focus:ring-0">
            </div>
        </header>

        <div class="mt-12 space-y-3">
            @forelse ($faqs as $i => $faq)
                <div x-show="!q || @js(\Illuminate\Support\Str::lower($faq->question.' '.strip_tags($faq->answer))).includes(q.toLowerCase())"
                     class="overflow-hidden rounded-3xl bg-white shadow-card">
                    <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}"
                            class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold sm:px-8">
                        {{ $faq->question }}
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-rose-50 text-rose-600 transition" :class="open === {{ $i }} && 'rotate-45 bg-rose-600 text-white'"><x-heroicon-m-plus class="h-4 w-4" /></span>
                    </button>
                    <div x-show="open === {{ $i }}" x-collapse><div class="prose-gift px-6 pb-6 sm:px-8">{!! nl2br(e($faq->answer)) !!}</div></div>
                </div>
            @empty
                <p class="card p-10 text-center text-plum-900/60">Questions are coming soon. Meanwhile, just ask us!</p>
            @endforelse
        </div>

        <div class="mt-14 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('track') }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lift"><x-heroicon-o-truck class="h-7 w-7 text-rose-500" /><p class="mt-3 font-semibold">Track an order</p><p class="text-sm text-plum-900/55">See exactly where your gift is.</p></a>
            <a href="{{ route('contact') }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lift"><x-heroicon-o-chat-bubble-left-right class="h-7 w-7 text-rose-500" /><p class="mt-3 font-semibold">Write to us</p><p class="text-sm text-plum-900/55">We reply within a day.</p></a>
            <a href="{{ route('search', ['personal' => 1]) }}" class="card group p-6 transition hover:-translate-y-1 hover:shadow-lift"><x-heroicon-o-sparkles class="h-7 w-7 text-rose-500" /><p class="mt-3 font-semibold">Personalised gifts</p><p class="text-sm text-plum-900/55">Names, notes and photos.</p></a>
        </div>
    </div>
@endsection
