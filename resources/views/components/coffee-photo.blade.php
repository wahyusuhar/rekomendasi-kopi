{{--
    Foto kopi; tanpa foto tampil blok warna polos berisi inisial nama, bukan gambar stok.
    tone="night" untuk halaman responden (tanpa border, warna gelap; radius diatur pemanggil).
--}}
@props(['coffee', 'tone' => 'light'])

@php
    $night = $tone === 'night';
@endphp

@if ($coffee->photo_path)
    <img src="{{ asset('storage/'.$coffee->photo_path) }}" alt="Foto {{ $coffee->name }}"
        {{ $attributes->class($night ? 'shrink-0 object-cover' : 'shrink-0 rounded-md border border-line object-cover') }}>
@else
    <span aria-hidden="true"
        {{ $attributes->class($night
            ? 'flex shrink-0 items-center justify-center bg-night-track font-extrabold text-night-muted'
            : 'flex shrink-0 items-center justify-center rounded-md bg-coffee/15 font-display font-semibold text-coffee') }}>
        {{ Str::of($coffee->name)->explode(' ')->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->join('') }}
    </span>
@endif
