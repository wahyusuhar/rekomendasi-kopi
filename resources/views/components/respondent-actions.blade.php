{{-- Baris tombol di bawah halaman responden: slot "back" di kiri, isi utama (keterangan + tombol utama) di kanan. --}}
<div {{ $attributes->class('mt-9 flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between') }}>
    <div>{{ $back ?? '' }}</div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4.5 [&>a]:w-full [&>button]:w-full sm:[&>a]:w-auto sm:[&>button]:w-auto">
        {{ $slot }}
    </div>
</div>
