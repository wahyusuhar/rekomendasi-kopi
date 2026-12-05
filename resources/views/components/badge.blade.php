@props(['variant' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
    match ($variant) {
        'accent' => 'border-coffee/30 bg-coffee/10 text-coffee',
        'leaf' => 'border-leaf/30 bg-leaf/10 text-leaf',
        'success' => 'border-success/30 bg-success/10 text-success',
        'warning' => 'border-warning/30 bg-warning/10 text-warning',
        'danger' => 'border-danger/30 bg-danger/10 text-danger',
        default => 'border-line bg-cream text-muted',
    },
]) }}>{{ $slot }}</span>
