{{-- Pilihan tunggal berupa tombol kartu (ramah HP); options: value => label. Pilihan berteks panjang pakai columns=1. --}}
@props(['model', 'label', 'options', 'columns' => 1])

<fieldset>
    <legend class="mb-2.5 text-base font-semibold text-espresso">{{ $label }}</legend>
    <div @class(['grid gap-2.5', 'grid-cols-2' => $columns === 2])>
        @foreach ($options as $value => $optionLabel)
            <label class="relative">
                <input type="radio" wire:model.live="{{ $model }}" value="{{ $value }}" class="peer sr-only">
                <span @class([
                    'flex h-full min-h-12 min-w-0 cursor-pointer items-center rounded-md border bg-surface px-3 py-2.5 text-left text-[15px] leading-snug text-espresso [overflow-wrap:anywhere] sm:px-4 sm:text-base',
                    'hover:border-coffee peer-checked:border-coffee peer-checked:bg-coffee/10 peer-checked:font-semibold',
                    'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-coffee',
                    'border-danger' => $errors->has($model),
                    'border-line' => ! $errors->has($model),
                ])>{!! str_replace('/', '/<wbr>', e($optionLabel)) !!}</span>
            </label>
        @endforeach
    </div>
    <x-input-error :for="$model" />
</fieldset>
