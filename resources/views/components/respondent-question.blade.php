{{--
    Baris pertanyaan halaman responden: pertanyaan di kolom kiri (320px), jawaban di kanan, dipisah garis bawah.
    Di bawah lebar md menjadi satu kolom. "for" diisi untuk input teks (label biasa); tanpa "for" baris menjadi
    role="group" yang dilabeli teks pertanyaan, untuk sekelompok radio.
--}}
@props(['id', 'label', 'hint' => null, 'eyebrow' => null, 'for' => null])

<div {{ $attributes->class('grid items-start gap-4 border-b border-night-line py-7 md:grid-cols-[320px_minmax(0,1fr)] md:gap-10') }}
    @unless ($for) role="group" aria-labelledby="{{ $id }}-label" @endunless>
    <div>
        @if ($eyebrow)
            <p class="mb-1.5 text-[13px] font-bold text-night-caramel">{{ $eyebrow }}</p>
        @endif
        @if ($for)
            <label for="{{ $for }}" id="{{ $id }}-label" class="block text-[17px] leading-[1.4] font-semibold">{{ $label }}</label>
        @else
            <p id="{{ $id }}-label" class="text-[17px] leading-[1.4] font-semibold">{{ $label }}</p>
        @endif
        @if ($hint)
            <p class="mt-1.5 text-sm leading-normal text-night-muted">{{ $hint }}</p>
        @endif
    </div>
    <div class="min-w-0">
        {{ $slot }}
    </div>
</div>
