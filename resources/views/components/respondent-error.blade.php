{{-- Pesan error validasi versi tema gelap halaman responden (x-input-error tetap dipakai admin). --}}
@props(['for'])

@error($for)
    <p id="{{ str_replace('.', '-', $for) }}-error" {{ $attributes->class('mt-2 text-sm text-night-danger') }}>{{ $message }}</p>
@enderror
