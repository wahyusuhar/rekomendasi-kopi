{{--
    Perbandingan rasa berupa garis batang: karamel = selera responden (a), krem = profil kopi (b), angka "a / b" di kanan.
    detail = calculation_detail rekomendasi (berisi vektor a dan b per atribut).
--}}
@use('App\Support\Format')
@props(['detail'])

@php
    $max = config('coffee.scale.max');
@endphp

<div {{ $attributes }}>
    <div class="mb-1.5 flex gap-4.5 text-[13px] text-night-muted" aria-hidden="true">
        <span class="flex items-center gap-1.5"><span class="inline-block size-2.5 rounded-[2px] bg-night-caramel"></span>Seleramu</span>
        <span class="flex items-center gap-1.5"><span class="inline-block size-2.5 rounded-[2px] bg-night-cream"></span>Kopi ini</span>
    </div>

    <dl>
        @foreach (config('coffee.attributes') as $attribute => $label)
            @php
                $a = $detail['a'][$attribute];
                $b = $detail['b'][$attribute];
            @endphp
            <div class="grid grid-cols-[84px_minmax(0,1fr)_auto] items-center gap-3 py-1.5 sm:grid-cols-[96px_minmax(0,1fr)_auto]">
                <dt class="text-sm text-night-muted">{{ $label }}</dt>
                <dd class="contents">
                    <span class="flex flex-col gap-1" aria-hidden="true">
                        <span class="h-1.5 rounded-[3px] bg-night-track">
                            <span class="block h-1.5 rounded-[3px] bg-night-caramel" style="width: {{ min(100, $a / $max * 100) }}%"></span>
                        </span>
                        <span class="h-1.5 rounded-[3px] bg-night-track">
                            <span class="block h-1.5 rounded-[3px] bg-night-cream" style="width: {{ min(100, $b / $max * 100) }}%"></span>
                        </span>
                    </span>
                    <span class="min-w-14 text-right text-[13px] whitespace-nowrap text-night-muted tabular-nums">
                        <span class="sr-only">Seleramu</span> {{ $a }} <span aria-hidden="true">/</span>
                        <span class="sr-only">, kopi ini</span> {{ Format::decimal($b) }}
                    </span>
                </dd>
            </div>
        @endforeach
    </dl>
</div>
