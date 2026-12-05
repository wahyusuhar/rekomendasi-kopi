{{-- Judul halaman responden: kata awal warna espresso, lanjutannya warna kopi. --}}
@props(['lead', 'accent' => null, 'subtitle' => null, 'centered' => false])

<div {{ $attributes->class(['text-center', 'md:text-left' => ! $centered]) }}>
    <h1 class="font-display text-3xl leading-tight font-semibold text-espresso lg:text-4xl">
        {{ $lead }}@if ($accent) <span class="text-coffee">{{ $accent }}</span>@endif
    </h1>
    @if ($subtitle)
        <p class="mt-2 text-base text-muted">{{ $subtitle }}</p>
    @endif
</div>
