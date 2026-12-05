@props(['icon' => 'inbox'])

<div {{ $attributes->class('flex flex-col items-center gap-3 rounded-lg border border-dashed border-line px-6 py-10 text-center') }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="size-5 text-muted" aria-hidden="true" />
    <p class="max-w-sm text-sm text-muted">{{ $slot }}</p>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
