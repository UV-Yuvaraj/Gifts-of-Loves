<x-filament-widgets::widget>
    <div class="gol-hero p-6 sm:p-8 lg:p-10">
        {{-- Decorative ribbon & bow --}}
        <svg class="gol-hero-ribbon" viewBox="0 0 200 200" fill="none" aria-hidden="true">
            <path d="M100 96c-40-26-52-52-34-64 14-9 30 2 34 22 4-20 20-31 34-22 18 12 6 38-34 64z" fill="#fff"/>
            <rect x="92" y="96" width="16" height="104" fill="#fff"/>
            <rect x="0" y="92" width="200" height="16" fill="#fff"/>
        </svg>

        <div class="relative grid items-center gap-8 lg:grid-cols-[1.35fr_1fr]">
            <div>
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.25em] text-white/60">
                    <span class="inline-block h-px w-8 bg-white/40"></span>
                    {{ $date }}
                </p>

                <h2 class="mt-3 text-3xl font-semibold leading-tight sm:text-4xl lg:text-[2.75rem]">
                    {{ $greeting }}, <em>{{ $name }}</em> <span class="inline-block origin-bottom-right animate-[wave_2.4s_ease-in-out_1]">✨</span>
                </h2>

                <p class="mt-3 max-w-xl text-[0.95rem] leading-relaxed text-white/80">
                    {{ $message }}
                </p>

                <div class="mt-6 flex flex-wrap gap-2.5">
                    @foreach ($actions as $action)
                        <a href="{{ $action['url'] }}" wire:navigate class="gol-glass-pill {{ $action['solid'] ? 'is-solid' : '' }}">
                            {{ $action['label'] }}
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($tiles as $tile)
                    <div class="gol-glass-tile">
                        <div class="flex items-center justify-between">
                            <span class="text-[0.7rem] font-semibold uppercase tracking-[0.16em] text-white/60">{{ $tile['label'] }}</span>
                            <span class="text-lg">{{ $tile['icon'] }}</span>
                        </div>
                        <div class="gol-display mt-2 text-3xl font-semibold">{{ $tile['value'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
