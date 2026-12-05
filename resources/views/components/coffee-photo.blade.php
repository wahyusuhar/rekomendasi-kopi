{{-- Foto kopi; tanpa foto tampil blok warna polos berisi inisial nama, bukan gambar stok. --}}
@props(['coffee'])

@if ($coffee->photo_path)
    <img src="{{ asset('storage/'.$coffee->photo_path) }}" alt="Foto {{ $coffee->name }}"
        {{ $attributes->class('shrink-0 rounded-md border border-line object-cover') }}>
@else
    <span aria-hidden="true"
        {{ $attributes->class('flex shrink-0 items-center justify-center rounded-md bg-coffee/15 font-display font-semibold text-coffee') }}>
        {{ Str::of($coffee->name)->explode(' ')->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->join('') }}
    </span>
@endif
