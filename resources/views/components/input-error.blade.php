@props(['for'])

@error($for)
    <p id="{{ $for }}-error" {{ $attributes->class('mt-1.5 text-sm text-danger') }}>{{ $message }}</p>
@enderror
