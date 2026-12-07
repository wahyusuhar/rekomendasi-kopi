{{--
    datasets: [['label' => ..., 'data' => [6 nilai sesuai urutan config], 'color' => nama token]]
    wire:ignore: render ulang Livewire (misalnya saat modal dibuka) tidak boleh menyentuh kanvas Chart.js; grafik diganti lewat wire:key saat datanya berubah.
--}}
@props(['datasets', 'label'])

@php
    $config = ['labels' => array_values(config('coffee.attributes')), 'datasets' => $datasets];
@endphp

<div wire:key="radar-{{ md5(json_encode($config)) }}" wire:ignore x-data="radarChart(@js($config))" {{ $attributes->class('relative h-72') }}>
    <canvas x-ref="canvas" role="img" aria-label="{{ $label }}"></canvas>
</div>
