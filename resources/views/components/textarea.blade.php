@props(['name' => null, 'rows' => 3])

@php
    $key = $name ?? $attributes->wire('model')->value();
    $invalid = $key && $errors->has($key);
@endphp

<textarea
    rows="{{ $rows }}"
    @if ($name) name="{{ $name }}" @endif
    id="{{ $attributes->get('id', $key) }}"
    @if ($invalid) aria-invalid="true" aria-describedby="{{ $key }}-error" @endif
    {{ $attributes->except('id')->class([
        'block w-full rounded-md border bg-surface px-3 py-2 text-sm text-espresso placeholder:text-muted/70',
        'focus:border-coffee focus:ring-2 focus:ring-coffee/20 focus:outline-none',
        'border-danger' => $invalid,
        'border-line' => ! $invalid,
    ]) }}
>{{ $slot }}</textarea>
