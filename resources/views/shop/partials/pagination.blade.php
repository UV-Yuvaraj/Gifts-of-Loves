@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pages" class="flex flex-col items-center gap-4">
        <div class="flex items-center gap-1.5 rounded-full bg-white p-1.5 shadow-card">
            @if ($paginator->onFirstPage())
                <span class="grid h-10 w-10 place-items-center rounded-full text-plum-900/25"><x-heroicon-m-chevron-left class="h-5 w-5" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid h-10 w-10 place-items-center rounded-full hover:bg-rose-50 hover:text-rose-600" aria-label="Previous page"><x-heroicon-m-chevron-left class="h-5 w-5" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-plum-900/40">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid h-10 min-w-10 place-items-center rounded-full bg-plum-900 px-3 text-sm font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid h-10 min-w-10 place-items-center rounded-full px-3 text-sm font-semibold hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid h-10 w-10 place-items-center rounded-full hover:bg-rose-50 hover:text-rose-600" aria-label="Next page"><x-heroicon-m-chevron-right class="h-5 w-5" /></a>
            @else
                <span class="grid h-10 w-10 place-items-center rounded-full text-plum-900/25"><x-heroicon-m-chevron-right class="h-5 w-5" /></span>
            @endif
        </div>
        <p class="text-xs text-plum-900/50">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} gifts</p>
    </nav>
@endif
