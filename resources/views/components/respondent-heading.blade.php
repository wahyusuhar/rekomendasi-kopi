{{-- Judul halaman responden tanpa banner foto (hasil, lanjutkan, terima kasih). --}}
@props(['title', 'eyebrow' => null, 'subtitle' => null])

<div {{ $attributes }}>
    @if ($eyebrow)
        <p class="text-sm text-night-muted">{{ $eyebrow }}</p>
    @endif
    <h1 class="mt-1.5 text-[28px] leading-[1.15] font-extrabold tracking-[-0.02em] sm:text-4xl">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-3 max-w-160 text-base leading-[1.55] text-night-photo">{{ $subtitle }}</p>
    @endif
</div>
