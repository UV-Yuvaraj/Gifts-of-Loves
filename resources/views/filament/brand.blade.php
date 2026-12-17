@php($logo = \App\Models\Setting::logoUrl())
<div class="gol-brand">
    @if ($logo)
        <img src="{{ $logo }}" alt="" class="gol-brand-mark gol-brand-logo">
    @else
    <svg class="gol-brand-mark" viewBox="0 0 48 48" aria-hidden="true">
        <defs>
            <linearGradient id="golMarkBg" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#fb7185" />
                <stop offset=".55" stop-color="#e11d48" />
                <stop offset="1" stop-color="#881337" />
            </linearGradient>
            <linearGradient id="golMarkGold" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#fde6b0" />
                <stop offset="1" stop-color="#c8963e" />
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="46" height="46" rx="14" fill="url(#golMarkBg)" />
        <circle cx="38" cy="10" r="9" fill="#fff" fill-opacity=".10" />
        <rect x="12.5" y="23" width="23" height="15" rx="3" fill="#fff" fill-opacity=".96" />
        <rect x="10.5" y="18" width="27" height="6.5" rx="2.5" fill="#fff" />
        <rect x="22.3" y="18" width="3.4" height="20" fill="url(#golMarkGold)" />
        <path d="M24 20.2c-5.6-3.4-7.6-6.6-5.6-8.6 1.6-1.6 4.2-1 5.6 1.4 1.4-2.4 4-3 5.6-1.4 2 2 0 5.2-5.6 8.6z" fill="url(#golMarkGold)" />
    </svg>
    @endif
    <span class="gol-brand-words">
        <span class="gol-brand-text">Gifts <em>of</em> Loves</span>
        <span class="gol-brand-sub">{{ $sub ?? 'Studio' }}</span>
    </span>
</div>
