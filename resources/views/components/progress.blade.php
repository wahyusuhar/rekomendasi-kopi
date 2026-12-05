@props(['step', 'total' => 4])

<div {{ $attributes->class('mb-4 sm:mb-5') }}>
    <p class="text-sm font-medium text-muted">Langkah {{ $step }} dari {{ $total }}</p>
    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Langkah {{ $step }} dari {{ $total }}"
        aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $step }}">
        <div class="h-full rounded-full bg-coffee" style="width: {{ $step / $total * 100 }}%"></div>
    </div>
</div>
