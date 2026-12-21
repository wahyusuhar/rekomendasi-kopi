{{--
    Pertanyaan pilihan tunggal halaman responden dalam satu baris pertanyaan.
    options: value => label, atau value => ['short' => ..., 'label' => ...] (label panjang dibacakan pembaca layar).
    layout: 2, 4, atau 5 kolom segmented control (4 kolom menjadi 2 di HP), atau 'list' untuk daftar radio bulat.
    low/high: keterangan di bawah skala. live=false memakai wire:model biasa (dikirim saat submit).
    Slot (opsional) tampil di bawah pilihan, di kolom jawaban, misalnya panel edukasi.
--}}
@props([
    'model', 'label', 'options', 'layout' => 2, 'hint' => null, 'eyebrow' => null,
    'low' => null, 'high' => null, 'live' => true,
])

@php
    $id = str_replace('.', '-', $model);
    $invalid = $errors->has($model);
    $wireModel = $live ? 'wire:model.live' : 'wire:model';
@endphp

<x-respondent-question :id="$id" :label="$label" :hint="$hint" :eyebrow="$eyebrow" {{ $attributes }}>
    @if ($layout === 'list')
        <div @class([
            'overflow-hidden rounded-[12px] border bg-night-track',
            'border-night-danger' => $invalid,
            'border-night-line' => ! $invalid,
        ])>
            @foreach ($options as $value => $optionLabel)
                <label class="flex min-h-12.5 cursor-pointer items-center gap-3.5 border-b border-night-line px-4 py-3 text-[15px] last:border-b-0 [&:not(:has(:checked))]:hover:bg-night-line/60 has-checked:bg-night-caramel/10 has-checked:font-bold">
                    <input type="radio" name="{{ $id }}" {{ $wireModel }}="{{ $model }}" value="{{ $value }}"
                        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                        class="size-5 shrink-0 cursor-pointer appearance-none rounded-full border-[1.5px] border-night-muted/60 checked:border-2 checked:border-night-caramel checked:bg-night-caramel checked:shadow-[inset_0_0_0_3px_var(--color-night-track)] focus-visible:outline-2 focus-visible:outline-offset-2">
                    <span>{{ $optionLabel }}</span>
                </label>
            @endforeach
        </div>
    @else
        <div @class([
            'grid gap-1 rounded-[12px] border bg-night-track p-1',
            match ($layout) {
                5 => 'grid-cols-5',
                4 => 'grid-cols-2 sm:grid-cols-4',
                default => 'grid-cols-2',
            },
            'border-night-danger' => $invalid,
            'border-night-line' => ! $invalid,
        ])>
            @foreach ($options as $value => $option)
                @php
                    $short = is_array($option) ? $option['short'] : $option;
                    $long = is_array($option) ? $option['label'] : null;
                @endphp
                <label class="relative min-w-0">
                    <input type="radio" name="{{ $id }}" {{ $wireModel }}="{{ $model }}" value="{{ $value }}"
                        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                        class="peer sr-only">
                    <span @if ($long) title="{{ $long }}" @endif @class([
                        'flex h-full min-h-11.5 cursor-pointer items-center justify-center rounded-[9px] px-2 py-2 text-center text-[15px] leading-tight text-night-text',
                        'peer-[:not(:checked)]:hover:bg-night-line peer-checked:bg-night-caramel peer-checked:font-bold peer-checked:text-night-on-caramel',
                        'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-night-text',
                    ])>
                        {!! str_replace('/', '/<wbr>', e($short)) !!}
                        @if ($long)
                            <span class="sr-only">({{ $long }})</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
    @endif

    @if ($low || $high)
        <div class="mt-2 flex justify-between gap-4 text-xs text-night-muted">
            <span>{{ $low }}</span>
            <span class="text-right">{{ $high }}</span>
        </div>
    @endif

    <x-respondent-error :for="$model" />

    {{ $slot }}
</x-respondent-question>
