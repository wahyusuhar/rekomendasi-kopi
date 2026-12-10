{{-- Tombol halaman responden. variant: primary (karamel, 54px) atau link (teks redup, untuk "Kembali"). --}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $classes = match ($variant) {
        'link' => 'inline-flex min-h-11 items-center text-[15px] font-semibold text-night-muted underline underline-offset-4 hover:text-night-text',
        default => 'inline-flex min-h-13.5 items-center justify-center rounded-[12px] bg-night-caramel px-8 text-base font-bold text-night-on-caramel hover:bg-night-caramel/90 disabled:cursor-not-allowed disabled:opacity-60',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
