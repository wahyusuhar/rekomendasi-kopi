{{-- Pemberitahuan tema gelap halaman responden, tanpa ikon. variant: info (bawaan), warning, danger. --}}
@props(['variant' => 'info'])

<div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class([
    'rounded-[12px] border bg-night-surface px-5 py-4 text-[15px] leading-relaxed text-night-photo',
    'border-night-danger/60' => $variant === 'danger',
    'border-night-caramel/50' => $variant === 'warning',
    'border-night-line' => $variant === 'info',
]) }}>
    {{ $slot }}
</div>
