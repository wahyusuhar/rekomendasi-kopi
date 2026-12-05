@props(['for' => null])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class('mb-1.5 block text-sm font-medium text-espresso') }}>
    {{ $slot }}
</label>
