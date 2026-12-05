{{-- Ilustrasi dekoratif cangkir kopi (SVG flat, warna dari token); ukuran diatur lewat class, misalnya size-28. --}}
<svg viewBox="0 0 200 200" aria-hidden="true" focusable="false" {{ $attributes->class('shrink-0') }}>
    <circle cx="100" cy="104" r="88" class="fill-cream" />

    <g class="coffee-steam fill-none stroke-muted" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M80 80c-7-8 7-14 0-23s7-15 0-24" />
        <path d="M100 76c-7-8 7-14 0-23s7-15 0-24" />
        <path d="M120 80c-7-8 7-14 0-23s7-15 0-24" />
    </g>

    <ellipse cx="100" cy="158" rx="66" ry="13" class="fill-line" />
    <ellipse cx="100" cy="155" rx="44" ry="7" class="fill-surface" />

    <path d="M136 104c20-4 28 26 3 32" class="fill-none stroke-coffee" stroke-width="8" stroke-linecap="round" />
    <path d="M56 96h88v12c0 26-19 44-44 44s-44-18-44-44z" class="fill-coffee" />
    <ellipse cx="100" cy="96" rx="44" ry="10" class="fill-coffee" />
    <ellipse cx="100" cy="96" rx="37" ry="7" class="fill-espresso" />
    <ellipse cx="90" cy="95" rx="12" ry="2.5" class="fill-muted" />

    <g class="fill-espresso">
        <ellipse cx="34" cy="160" rx="10" ry="6.5" transform="rotate(-28 34 160)" />
        <ellipse cx="166" cy="168" rx="10" ry="6.5" transform="rotate(22 166 168)" />
        <ellipse cx="150" cy="182" rx="8.5" ry="5.5" transform="rotate(-12 150 182)" />
    </g>
    <g class="fill-none stroke-coffee" stroke-width="1.8" stroke-linecap="round">
        <path d="M27 164c5-1 9-6 14-8" />
        <path d="M158 165c5 0 10 4 16 6" />
        <path d="M143 183c5-1 10-2 15-2" />
    </g>
</svg>
