@use('App\Support\Format')

@php
    $recommendations = $respondent->recommendations;
    $top = $recommendations->first();
    $others = $recommendations->slice(1);
    $segmentName = $respondent->segment->name;
@endphp

<x-layouts::public title="Rekomendasi kopimu">
    <div class="mx-auto max-w-280 px-4 pt-6 pb-18 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <x-respondent-heading eyebrow="Langkah 3 dari 4" title="Rekomendasi untukmu" />

            <dl class="flex overflow-hidden rounded-[12px] border border-night-line">
                <div class="px-5.5 py-3.5">
                    <dt class="text-xs text-night-muted">Tipe seleramu</dt>
                    <dd class="mt-0.5 text-xl font-extrabold text-night-caramel">{{ $segmentName }}</dd>
                </div>
                <div class="border-l border-night-line px-5.5 py-3.5">
                    <dt class="text-xs text-night-muted">Kode responden</dt>
                    <dd class="mt-0.5 text-xl font-extrabold tabular-nums">{{ $respondent->code }}</dd>
                </div>
            </dl>
        </div>

        <p class="mt-3 text-[15px] leading-[1.55] text-night-photo">
            {{ $respondent->segment_reason }}
            Simpan kode <strong class="text-night-text">{{ $respondent->code }}</strong> dan inisial
            <strong class="text-night-text">{{ $respondent->initials }}</strong> untuk membuka hasil lagi dan mengisi kuesioner kepuasan nanti.
        </p>

        <h2 class="sr-only">{{ $recommendations->count() }} kopi yang paling cocok untukmu</h2>

        @if ($top)
            <article class="mt-7 grid overflow-hidden rounded-[20px] border border-night-line bg-night-surface md:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
                <div class="relative min-h-80 md:min-h-115">
                    <x-coffee-photo :coffee="$top->coffee" tone="night" class="absolute inset-0 size-full text-6xl" />
                    <div aria-hidden="true" class="night-shade-bottom absolute inset-0"></div>
                    <div class="absolute inset-x-5 bottom-6 sm:inset-x-7">
                        <p class="text-sm text-night-photo">Pilihan {{ $top->rank }}</p>
                        <h3 class="mt-1 text-[28px] leading-tight font-extrabold sm:text-[32px]">{{ $top->coffee->name }}</h3>
                        <p class="mt-0.5 text-sm text-night-photo">{{ $top->coffee->bean_origin }} · {{ $top->coffee->brew_method }}</p>
                    </div>
                </div>

                <div class="min-w-0 px-5 py-7 sm:px-8">
                    <p class="text-[40px] font-extrabold tracking-[-0.02em] text-night-caramel tabular-nums sm:text-5xl">
                        {{ Format::decimal($top->similarity * 100, 1) }}%
                        <span class="text-base font-medium tracking-normal text-night-muted">cocok</span>
                    </p>
                    <x-respondent-taste-bars :detail="$top->calculation_detail" class="mt-3.5" />
                    <x-respondent-calculation :detail="$top->calculation_detail" :segment="$segmentName" class="mt-4" />
                </div>
            </article>
        @endif

        @if ($others->isNotEmpty())
            <ol class="mt-3 border-t border-night-line">
                @foreach ($others as $recommendation)
                    <li class="border-b border-night-line">
                        <details class="group">
                            <summary class="flex cursor-pointer list-none items-center gap-4 py-5 sm:gap-5 [&::-webkit-details-marker]:hidden">
                                <span class="w-6 shrink-0 text-[22px] font-extrabold text-night-muted tabular-nums sm:w-7">
                                    <span class="sr-only">Pilihan</span> {{ $recommendation->rank }}
                                </span>
                                <x-coffee-photo :coffee="$recommendation->coffee" tone="night" class="size-14 rounded-[10px] text-lg sm:size-18" />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-lg font-bold">{{ $recommendation->coffee->name }}</span>
                                    <span class="mt-0.5 block text-sm text-night-muted">{{ $recommendation->coffee->bean_origin }} · {{ $recommendation->coffee->brew_method }}</span>
                                    <span class="mt-1 block text-sm font-semibold text-night-muted underline underline-offset-4 sm:hidden">
                                        <span class="group-open:hidden">Lihat perbandingan rasa</span>
                                        <span class="hidden group-open:inline">Tutup perbandingan rasa</span>
                                    </span>
                                </span>
                                <span class="hidden text-sm font-semibold text-night-muted underline underline-offset-4 group-hover:text-night-text sm:inline">
                                    <span class="group-open:hidden">Lihat perbandingan rasa</span>
                                    <span class="hidden group-open:inline">Tutup perbandingan rasa</span>
                                </span>
                                <span class="shrink-0 text-right text-xl font-extrabold text-night-caramel tabular-nums sm:w-30 sm:text-2xl">
                                    {{ Format::decimal($recommendation->similarity * 100, 1) }}%
                                </span>
                            </summary>

                            <div class="grid gap-5 pb-6 md:grid-cols-2 md:gap-8 md:pl-12">
                                <x-respondent-taste-bars :detail="$recommendation->calculation_detail" />
                                <x-respondent-calculation :detail="$recommendation->calculation_detail" :segment="$segmentName" class="self-start" />
                            </div>
                        </details>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($hasAnsweredSatisfaction)
            <x-respondent-alert class="mt-9">Kuesioner kepuasanmu sudah terkirim. Terima kasih!</x-respondent-alert>
        @else
            <x-respondent-actions>
                <span class="text-sm text-night-muted">Isi setelah mencicipi salah satu kopinya.</span>
                <x-respondent-button :href="route('respondent.satisfaction')">Isi kuesioner kepuasan</x-respondent-button>
            </x-respondent-actions>
        @endif
    </div>
</x-layouts::public>
