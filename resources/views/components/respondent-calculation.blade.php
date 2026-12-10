{{--
    Kotak "Cara menghitung": angka Weighted Cosine Similarity yang tersimpan di calculation_detail rekomendasi
    (bobot w, suku w·a·b, akar, penyebut, dan skor), hanya ditampilkan ulang tanpa dihitung lagi.
--}}
@use('App\Support\Format')
@props(['detail', 'segment'])

@php
    $attributeLabels = config('coffee.attributes');
@endphp

<div data-calculation {{ $attributes->class('rounded-[10px] bg-night-track px-4 py-3.5 text-[13px] leading-[1.7] text-night-photo') }}>
    <p class="mb-0.5 font-bold text-night-text">Cara menghitung (bobot tipe {{ $segment }})</p>
    <p>Weighted Cosine Similarity antara seleramu (a) dan profil kopi (b), dengan bobot w.</p>
    <p class="[overflow-wrap:anywhere]">
        Bobot:
        @foreach ($attributeLabels as $attribute => $label)
            {{ Str::lower($label) }} {{ Format::decimal($detail['w'][$attribute], 4) }}@unless ($loop->last) · @endunless
        @endforeach
    </p>
    <p class="[overflow-wrap:anywhere]">
        w × a × b:
        {{ collect($attributeLabels)->keys()->map(fn ($attribute) => Format::decimal($detail['terms'][$attribute], 4))->join(' + ') }}
        = <b class="text-night-text">{{ Format::decimal($detail['numerator'], 4) }}</b>
    </p>
    <p>√Σ(w × a²) = {{ Format::decimal($detail['root_a'], 4) }} · √Σ(w × b²) = {{ Format::decimal($detail['root_b'], 4) }}</p>
    <p>
        Skor = {{ Format::decimal($detail['numerator'], 4) }} ÷ ({{ Format::decimal($detail['root_a'], 4) }} × {{ Format::decimal($detail['root_b'], 4) }})
        = {{ Format::decimal($detail['numerator'], 4) }} ÷ {{ Format::decimal($detail['denominator'], 4) }}
        = <b class="text-night-text">{{ Format::decimal($detail['similarity'], 4) }}</b>
    </p>
</div>
