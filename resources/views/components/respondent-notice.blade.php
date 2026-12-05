@props(['count'])

@if ($count > 0)
    <x-alert variant="warning" {{ $attributes }}>
        Sudah ada {{ $count }} responden. Perubahan di halaman ini hanya berlaku untuk responden berikutnya;
        hasil responden sebelumnya tidak berubah.
    </x-alert>
@endif
