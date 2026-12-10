{{-- Input teks tema gelap halaman responden; id dan pesan error mengikuti nama wire:model. --}}
@php
    $key = $attributes->wire('model')->value();
    $id = str_replace('.', '-', $key);
    $invalid = $errors->has($key);
@endphp

<input type="text" id="{{ $attributes->get('id', $id) }}"
    @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
    {{ $attributes->except('id')->class([
        'block min-h-12 w-full rounded-[12px] border bg-night-track px-4 text-base tracking-[1px] text-night-text placeholder:tracking-normal placeholder:text-night-muted/70',
        'focus:border-night-caramel focus:outline-2 focus:outline-offset-2 focus:outline-night-text',
        'border-night-danger' => $invalid,
        'border-night-line' => ! $invalid,
    ]) }}>
