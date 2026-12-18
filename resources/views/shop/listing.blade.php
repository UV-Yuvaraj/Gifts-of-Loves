@extends('layouts.shop')

@php
    use App\Services\Catalog;
    $filters = array_filter(request()->only(['min', 'max', 'stock', 'personal', 'photo', 'sale']), fn ($v) => $v !== null && $v !== '');
    $sort = request('sort', 'popular');
    $labels = ['stock' => 'In stock', 'personal' => 'Personalisable', 'photo' => 'With your photo', 'sale' => 'On offer'];
    $imageUrl = $image ? \Illuminate\Support\Facades\Storage::disk('public')->url($image) : null;
    [$lo, $hi] = $range;
@endphp

@section('title', $seoTitle)
@section('description', $seoDescription ?? '')

@section('content')
    {{-- ═══ Header ═════════════════════════════════════════════════ --}}
    <section class="relative overflow-hidden">
        <div class="shell pt-6 sm:pt-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-plum-900/50">
                <a href="{{ route('home') }}" class="hover:text-rose-600">Home</a>
                @foreach ($trail as $crumb)
                    <x-heroicon-m-chevron-right class="h-3 w-3" /><a href="{{ $crumb['url'] }}" class="hover:text-rose-600">{{ $crumb['label'] }}</a>
                @endforeach
                <x-heroicon-m-chevron-right class="h-3 w-3" /><span class="text-plum-900/80">{{ $kind === 'search' ? 'Search' : $heading }}</span>
            </nav>

            <div @class(['relative mt-5 overflow-hidden rounded-[2.25rem]', 'min-h-[15rem] bg-plum-900 text-white shadow-lift' => $imageUrl, 'bg-gradient-to-br from-rose-100 via-cream-50 to-gold-100' => ! $imageUrl])>
                @if ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-plum-950/85 via-plum-950/45 to-transparent"></div>
                @else
                    <div class="paper absolute inset-0 opacity-70"></div>
                    <x-heroicon-s-heart class="pointer-events-none absolute -right-8 -top-10 h-56 w-56 rotate-12 text-rose-200/60" />
                @endif
                <div class="relative max-w-2xl px-7 py-10 sm:px-12 sm:py-14">
                    <p @class(['eyebrow', 'text-gold-200' => $imageUrl])>{{ ['category' => 'Category', 'collection' => 'Collection', 'search' => 'Search'][$kind] }}</p>
                    <h1 class="mt-2 font-display text-4xl font-semibold leading-tight sm:text-5xl">{{ $heading }}</h1>
                    @if ($description)
                        <p @class(['mt-3 max-w-xl text-base leading-relaxed', 'text-white/80' => $imageUrl, 'text-plum-900/70' => ! $imageUrl])>{{ $description }}</p>
                    @endif
                    <p @class(['mt-5 text-sm font-semibold', 'text-white/70' => $imageUrl, 'text-plum-900/55' => ! $imageUrl])>
                        {{ $products->total() }} {{ \Illuminate\Support\Str::plural('gift', $products->total()) }}
                        @if ($kind === 'collection' && $collection->ends_at) · until {{ $collection->ends_at->format('j M') }} @endif
                    </p>
                    @if ($kind === 'search')
                        <form action="{{ route('search') }}" class="mt-6 flex max-w-lg gap-2 rounded-full bg-white p-1.5 shadow-card">
                            <input name="q" value="{{ $term ?? '' }}" placeholder="Search again…" class="min-w-0 flex-1 border-0 bg-transparent px-4 text-sm focus:ring-0">
                            <button class="btn-primary btn-sm">Search</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($subcategories->isNotEmpty())
                <div class="scrollbar-none -mx-4 mt-6 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach ($subcategories as $sub)
                        <a href="{{ route('category', $sub) }}" class="chip shrink-0">{{ $sub->name }}</a>
                    @endforeach
                </div>
            @endif

            @if ($banner)
                <a href="{{ safe_link($banner->link) }}" class="mt-6 flex items-center justify-between gap-4 overflow-hidden rounded-3xl bg-gradient-to-r from-gold-200 to-rose-100 px-6 py-4 text-sm font-semibold text-plum-900">
                    <span>✦ {{ $banner->title }} @if ($banner->subtitle)<span class="font-normal text-plum-900/65">· {{ $banner->subtitle }}</span>@endif</span>
                    <x-heroicon-m-arrow-right class="h-4 w-4 shrink-0" />
                </a>
            @endif
        </div>
    </section>

    {{-- ═══ Filters + grid ═════════════════════════════════════════ --}}
    <section class="shell mt-8" x-data="{ filters: false }">
        <div class="grid gap-8 lg:grid-cols-12">
            {{-- Filter panel (sidebar on desktop, drawer on mobile) --}}
            <div class="lg:col-span-3">
                <div x-cloak x-show="filters" x-transition.opacity class="fixed inset-0 z-50 bg-plum-950/50 backdrop-blur-sm lg:hidden" @click="filters = false"></div>
                <form method="get" id="filters"
                      :class="filters ? 'translate-y-0' : 'translate-y-full lg:translate-y-0'"
                      class="fixed inset-x-0 bottom-0 z-50 max-h-[85vh] translate-y-full overflow-y-auto rounded-t-[2rem] bg-cream-50 p-6 shadow-2xl transition duration-300 lg:sticky lg:top-36 lg:z-0 lg:max-h-none lg:translate-y-0 lg:rounded-4xl lg:bg-white lg:shadow-card">
                    @if ($kind === 'search')<input type="hidden" name="q" value="{{ $term ?? '' }}">@endif
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <div class="flex items-center justify-between">
                        <p class="font-display text-xl font-semibold">Filter</p>
                        <button type="button" class="icon-btn lg:hidden" @click="filters = false" aria-label="Close filters"><x-heroicon-o-x-mark class="h-5 w-5" /></button>
                    </div>

                    <fieldset class="mt-6">
                        <legend class="text-xs font-bold uppercase tracking-[0.16em] text-plum-900/50">Price</legend>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <label class="relative"><span class="sr-only">Minimum price</span>
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-plum-900/40">₹</span>
                                <input type="number" name="min" min="0" value="{{ request('min') }}" placeholder="{{ $lo }}" class="input pl-7">
                            </label>
                            <label class="relative"><span class="sr-only">Maximum price</span>
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-plum-900/40">₹</span>
                                <input type="number" name="max" min="0" value="{{ request('max') }}" placeholder="{{ $hi }}" class="input pl-7">
                            </label>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ([[0, 299], [300, 599], [600, 999], [1000, null]] as [$a, $b])
                                <a href="{{ request()->fullUrlWithQuery(['min' => $a ?: null, 'max' => $b, 'page' => null]) }}"
                                   @class(['rounded-full px-3 py-1.5 text-xs font-semibold ring-1 transition',
                                           'bg-plum-900 text-white ring-plum-900' => (string) request('min') === (string) ($a ?: '') && (string) request('max') === (string) $b,
                                           'bg-white text-plum-900 ring-plum-900/10 hover:ring-rose-300' => ! ((string) request('min') === (string) ($a ?: '') && (string) request('max') === (string) $b)])>
                                    {{ $b ? ($a ? inr($a, false).'–'.inr($b, false) : 'Under '.inr($b + 1, false)) : inr($a, false).'+' }}
                                </a>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="mt-7 space-y-3">
                        <legend class="mb-3 text-xs font-bold uppercase tracking-[0.16em] text-plum-900/50">Show me</legend>
                        @foreach ($labels as $key => $label)
                            <label class="flex cursor-pointer items-center justify-between gap-3 text-sm font-medium">
                                {{ $label }}
                                <span class="relative inline-flex">
                                    <input type="checkbox" name="{{ $key }}" value="1" @checked(request()->boolean($key)) onchange="this.form.submit()" class="peer sr-only">
                                    <span class="h-6 w-11 rounded-full bg-plum-900/15 transition peer-checked:bg-rose-500 peer-focus-visible:ring-2 peer-focus-visible:ring-rose-400"></span>
                                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>

                    <div class="mt-8 flex gap-2">
                        <button class="btn-primary flex-1">Apply</button>
                        @if ($filters)
                            <a href="{{ url()->current() }}{{ $kind === 'search' && ($term ?? '') !== '' ? '?q='.urlencode($term) : '' }}" class="btn-ghost">Clear</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="lg:col-span-9">
                {{-- Toolbar --}}
                <div class="mb-6 flex flex-wrap items-center gap-3">
                    <button type="button" class="btn-ghost btn-sm lg:hidden" @click="filters = true">
                        <x-heroicon-m-adjustments-horizontal class="h-4 w-4" /> Filter @if ($filters)<span class="grid h-5 w-5 place-items-center rounded-full bg-rose-600 text-[0.65rem] text-white">{{ count($filters) }}</span>@endif
                    </button>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($filters as $key => $value)
                            <a href="{{ request()->fullUrlWithQuery([$key => null, 'page' => null]) }}" class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100">
                                {{ $labels[$key] ?? ($key === 'min' ? 'From '.inr($value, false) : 'Up to '.inr($value, false)) }}
                                <x-heroicon-m-x-mark class="h-3.5 w-3.5" />
                            </a>
                        @endforeach
                    </div>
                    <label class="ml-auto flex items-center gap-2 text-sm">
                        <span class="hidden text-plum-900/55 sm:inline">Sort</span>
                        <select onchange="location = this.value" class="input w-auto rounded-full py-2 pr-10 font-semibold">
                            @foreach (Catalog::SORTS as $value => $label)
                                <option value="{{ request()->fullUrlWithQuery(['sort' => $value, 'page' => null]) }}" @selected($sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if ($products->isEmpty())
                    <div class="card flex flex-col items-center px-6 py-20 text-center">
                        <span class="grid h-20 w-20 place-items-center rounded-full bg-rose-50"><x-heroicon-o-gift class="h-10 w-10 text-rose-400" /></span>
                        <h2 class="mt-5 font-display text-2xl font-semibold">No gifts match, yet</h2>
                        <p class="mt-2 max-w-sm text-sm text-plum-900/60">Try fewer filters or a different word. Or tell us what you're looking for; we love making something special.</p>
                        <div class="mt-6 flex gap-3">
                            <a href="{{ route('search') }}" class="btn-primary btn-sm">Browse all gifts</a>
                            <a href="{{ route('contact') }}" class="btn-ghost btn-sm">Request a custom gift</a>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:gap-5 md:grid-cols-3">
                        @foreach ($products as $product)
                            <x-shop.product-card :product="$product" :eager="$loop->index < 4 && ! $imageUrl" class="animate-rise" style="animation-delay: {{ min($loop->index, 8) * 45 }}ms" />
                        @endforeach
                    </div>
                    <div class="mt-12">{{ $products->onEachSide(1)->links('shop.partials.pagination') }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
