{{-- icon=false untuk halaman responden, yang tidak memakai ikon; ikon hanya di halaman admin. --}}
@props(['variant' => 'success', 'icon' => true])

@php
    [$iconName, $classes, $iconClass] = match ($variant) {
        'warning' => ['triangle-alert', 'border-warning/40 bg-warning/10', 'text-warning'],
        'danger' => ['circle-alert', 'border-danger/40 bg-danger/10', 'text-danger'],
        default => ['circle-check', 'border-success/40 bg-success/10', 'text-success'],
    };
@endphp

<div role="{{ $variant === 'danger' ? 'alert' : 'status' }}"
    {{ $attributes->class(['flex gap-3 rounded-lg border px-4 py-3 text-sm text-espresso', $classes]) }}>
    @if ($icon)
        <x-dynamic-component :component="'lucide-'.$iconName" class="mt-0.5 size-4 shrink-0 {{ $iconClass }}" aria-hidden="true" />
    @endif
    <div>{{ $slot }}</div>
</div>
