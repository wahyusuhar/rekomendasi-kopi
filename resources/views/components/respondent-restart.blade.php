{{-- Tombol "Mulai untuk responden baru": melepas responden di perangkat ini (POST) lalu membuka langkah 1. variant mengikuti x-respondent-button. --}}
@props(['variant' => 'primary'])

<form method="POST" action="{{ route('respondent.restart') }}" {{ $attributes->class('w-full sm:w-auto') }}>
    @csrf
    <x-respondent-button type="submit" :variant="$variant" class="w-full sm:w-auto">{{ $slot->isEmpty() ? 'Mulai untuk responden baru' : $slot }}</x-respondent-button>
</form>
