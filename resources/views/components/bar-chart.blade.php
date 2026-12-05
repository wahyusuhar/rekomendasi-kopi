@props(['labels', 'data', 'label', 'color' => 'coffee', 'max' => null, 'suffix' => '', 'decimals' => 0])

@php
    $config = compact('labels', 'data', 'label', 'color', 'max', 'suffix', 'decimals');
@endphp

<div wire:key="bar-{{ md5(json_encode($config)) }}" x-data="barChart(@js($config))" {{ $attributes->class('relative h-72') }}>
    <canvas x-ref="canvas" role="img" aria-label="{{ $label }}"></canvas>
</div>
