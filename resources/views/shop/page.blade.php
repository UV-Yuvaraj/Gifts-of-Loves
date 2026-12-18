@extends('layouts.shop')

@section('title', $page->seo_title ?: $page->title)
@section('description', $page->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($page->content), 160))

@section('content')
    <article class="shell max-w-4xl pt-10 sm:pt-16">
        <header class="relative text-center">
            <span class="font-script text-3xl text-rose-500">{{ $store['name'] ?? 'Gifts of Loves' }}</span>
            <h1 class="mt-1 font-display text-4xl font-semibold leading-tight sm:text-6xl">{{ $page->title }}</h1>
            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-plum-900/45">Updated {{ $page->updated_at->format('j F Y') }}</p>
            <div class="mx-auto mt-8 flex max-w-xs items-center gap-3 text-rose-300"><span class="h-px flex-1 bg-current"></span>♥<span class="h-px flex-1 bg-current"></span></div>
        </header>
        <div class="card mt-10 px-6 py-10 sm:px-14 sm:py-14">
            <div class="prose-gift">{!! str($page->content ?? '')->sanitizeHtml() !!}</div>
        </div>
        <div class="mt-10 flex flex-wrap items-center justify-center gap-3 text-sm">
            <span class="text-plum-900/55">Something unclear?</span>
            <a href="{{ route('contact') }}" class="btn-ghost btn-sm">Ask us</a>
            <a href="{{ route('faq') }}" class="btn-ghost btn-sm">Read the FAQ</a>
        </div>
    </article>
@endsection
