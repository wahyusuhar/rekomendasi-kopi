{{-- Pilihan skala 1–5 berupa tombol; dipakai dengan wire:model. size lg = gaya tombol kartu halaman responden. --}}
@props(['model', 'label', 'size' => 'md', 'low' => null, 'high' => null, 'live' => false])

<fieldset>
    <legend @class([
        'text-espresso',
        'mb-1.5 text-sm font-medium' => $size === 'md',
        'mb-3 text-base font-semibold' => $size === 'lg',
    ])>{{ $label }}</legend>
    <div @class(['grid grid-cols-5', 'gap-1.5' => $size === 'md', 'gap-2' => $size === 'lg']) role="radiogroup">
        @foreach (range(config('coffee.scale.min'), config('coffee.scale.max')) as $value)
            <label class="relative">
                <input type="radio" wire:model{{ $live ? '.live' : '' }}="{{ $model }}" value="{{ $value }}" class="peer sr-only">
                <span @class([
                    'flex cursor-pointer items-center justify-center rounded-md border bg-surface text-espresso',
                    'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-coffee',
                    'h-10 text-sm font-semibold tabular-nums hover:border-coffee peer-checked:border-coffee peer-checked:bg-coffee peer-checked:text-surface' => $size === 'md',
                    'h-12 text-lg hover:border-coffee peer-checked:border-coffee peer-checked:bg-coffee/10 peer-checked:font-semibold peer-checked:text-coffee' => $size === 'lg',
                    'border-danger' => $errors->has($model),
                    'border-line' => ! $errors->has($model),
                ])>{{ $value }}</span>
            </label>
        @endforeach
    </div>
    @if ($low || $high)
        <div class="mt-1.5 flex justify-between gap-4 text-xs text-muted">
            <span>{{ $low }}</span>
            <span class="text-right">{{ $high }}</span>
        </div>
    @endif
    <x-input-error :for="$model" />
</fieldset>
