{{-- Decorative, animated background for the admin sign-in / password pages. Pure CSS + SVG, no images. --}}
@php
    $hearts = [
        ['x' => 6, 'size' => 1.1, 'dur' => 17, 'delay' => 0],
        ['x' => 14, 'size' => 0.7, 'dur' => 21, 'delay' => 6],
        ['x' => 22, 'size' => 1.5, 'dur' => 24, 'delay' => 12],
        ['x' => 31, 'size' => 0.9, 'dur' => 19, 'delay' => 3],
        ['x' => 42, 'size' => 0.6, 'dur' => 23, 'delay' => 9],
        ['x' => 55, 'size' => 1.2, 'dur' => 20, 'delay' => 14],
        ['x' => 63, 'size' => 0.8, 'dur' => 18, 'delay' => 5],
        ['x' => 72, 'size' => 1.6, 'dur' => 26, 'delay' => 1],
        ['x' => 81, 'size' => 0.7, 'dur' => 22, 'delay' => 10],
        ['x' => 89, 'size' => 1.0, 'dur' => 19, 'delay' => 7],
        ['x' => 95, 'size' => 1.3, 'dur' => 25, 'delay' => 15],
    ];
@endphp

<div class="gol-auth-backdrop" aria-hidden="true">
    <div class="gol-blob gol-blob-1"></div>
    <div class="gol-blob gol-blob-2"></div>
    <div class="gol-blob gol-blob-3"></div>
    <div class="gol-auth-grid"></div>

    @foreach ($hearts as $h)
        <span class="gol-float-heart" style="--x: {{ $h['x'] }}%; --s: {{ $h['size'] }}; --d: {{ $h['dur'] }}s; --delay: -{{ $h['delay'] }}s">♥</span>
    @endforeach

    {{-- Story on the left (wide screens) --}}
    <div class="gol-auth-story">
        <p class="gol-auth-eyebrow"><span></span> Gifts of Loves Studio</p>
        <h2>Every gift<br>tells a <em>love story.</em></h2>
        <p class="gol-auth-lead">Curate products, craft personalised orders and send little moments of joy across India.</p>

        <div class="gol-auth-stats">
            <div><strong>📸</strong><span>Photos straight<br>from the product page</span></div>
            <div><strong>🎨</strong><span>Every order<br>made by hand</span></div>
            <div><strong>🚚</strong><span>Tracked from studio<br>to doorstep</span></div>
        </div>
    </div>

    {{-- Polaroids on the right (wide screens) --}}
    <figure class="gol-polaroid gol-polaroid-1">
        <div class="gol-polaroid-photo gol-photo-sunset">
            <svg viewBox="0 0 120 90" preserveAspectRatio="none"><circle cx="84" cy="40" r="14" fill="#fff7d6" opacity=".9"/><path d="M0 70 L30 48 L52 62 L78 40 L120 66 L120 90 L0 90Z" fill="#7f1d1d" opacity=".55"/><path d="M0 78 L40 60 L70 74 L100 58 L120 70 L120 90 L0 90Z" fill="#4c0519" opacity=".7"/></svg>
        </div>
        <figcaption>Happy Anniversary ♥</figcaption>
    </figure>

    <figure class="gol-polaroid gol-polaroid-2">
        <div class="gol-polaroid-photo gol-photo-bloom">
            <svg viewBox="0 0 120 90"><g fill="#fff" opacity=".85"><circle cx="40" cy="45" r="9"/><circle cx="52" cy="38" r="9"/><circle cx="52" cy="53" r="9"/><circle cx="64" cy="45" r="9"/></g><circle cx="52" cy="45" r="6" fill="#fbbf24"/><path d="M52 58 Q50 75 46 86" stroke="#166534" stroke-width="3" fill="none"/></svg>
        </div>
        <figcaption>For Amma, with love</figcaption>
    </figure>

    <figure class="gol-polaroid gol-polaroid-3">
        <div class="gol-polaroid-photo gol-photo-night">
            <svg viewBox="0 0 120 90"><g fill="#fff"><circle cx="20" cy="18" r="1.4"/><circle cx="44" cy="10" r="1"/><circle cx="70" cy="22" r="1.6"/><circle cx="96" cy="12" r="1.1"/><circle cx="104" cy="34" r="1.3"/><circle cx="12" cy="40" r="1"/></g><path d="M86 28a12 12 0 1 1-10-16 9 9 0 0 0 10 16z" fill="#fde68a"/><path d="M0 72 Q30 58 60 70 T120 66 V90 H0Z" fill="#1e1b4b"/></svg>
        </div>
        <figcaption>Best friends, forever</figcaption>
    </figure>

    <div class="gol-gift-float">
        <svg viewBox="0 0 64 64"><rect x="12" y="28" width="40" height="28" rx="4" fill="#fff" opacity=".95"/><rect x="9" y="20" width="46" height="10" rx="3" fill="#ffe4e6"/><rect x="29" y="20" width="6" height="36" fill="#e11d48"/><path d="M32 20c-9-6-12-12-8-14 3-1.5 6 1 8 5 2-4 5-6.5 8-5 4 2 1 8-8 14z" fill="#e11d48"/></svg>
    </div>
</div>
