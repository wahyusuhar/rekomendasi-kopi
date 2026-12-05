@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-md border font-semibold',
        'disabled:cursor-not-allowed disabled:opacity-50 print:hidden',
        match ($variant) {
            'secondary' => 'border-line bg-surface text-espresso hover:border-coffee hover:text-coffee',
            'danger' => 'border-danger bg-danger text-surface hover:bg-danger/90',
            'danger-outline' => 'border-line bg-surface text-danger hover:border-danger',
            default => 'border-coffee bg-coffee text-surface hover:bg-coffee/90',
        },
        match ($size) {
            'sm' => 'min-h-8 px-3 text-xs',
            'lg' => 'min-h-12 px-6 text-base',
            default => 'min-h-10 px-4 text-sm',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
