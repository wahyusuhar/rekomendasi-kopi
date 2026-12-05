@use('App\Support\Format')

@php
    $attributeLabels = config('coffee.attributes');
@endphp

<x-layouts::public title="Rekomendasi kopimu">
    <x-progress :step="3" class="mx-auto max-w-3xl" />

    <x-respondent-card compact>
        <x-respondent-heading lead="Rekomendasi" accent="kopimu" centered />

        <section class="mt-6 rounded-lg border-2 border-dashed border-coffee/40 bg-cream px-4 py-5 text-center">
            <p class="text-sm text-muted">Kode respondenmu</p>
            <p class="mt-1 text-4xl font-bold tracking-wide text-coffee tabular-nums">{{ $respondent->code }}</p>
            <p class="mx-auto mt-3 max-w-sm text-sm text-espresso">
                Simpan atau screenshot kode ini. Kamu butuh kode ini dan inisial <strong>{{ $respondent->initials }}</strong>
                untuk membuka hasil lagi dan mengisi kuesioner kepuasan nanti.
            </p>
        </section>

        <section class="mt-6">
            <p class="text-sm text-muted">Seleramu termasuk</p>
            <p class="text-xl font-semibold text-espresso">{{ $respondent->segment->name }}</p>
            <p class="mt-1 text-base text-espresso">{{ $respondent->segment_reason }}</p>
        </section>

        <h2 class="mt-8 text-lg font-semibold text-espresso">
            {{ $respondent->recommendations->count() }} kopi yang paling cocok untukmu
        </h2>

        <ol class="mt-4 space-y-5">
            @foreach ($respondent->recommendations as $recommendation)
                @php
                    $coffee = $recommendation->coffee;
                    $detail = $recommendation->calculation_detail;
                @endphp
                <li class="rounded-lg border border-line bg-surface">
                    <div class="flex gap-4 p-4 sm:p-5">
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-sm font-semibold text-muted tabular-nums">#{{ $recommendation->rank }}</span>
                            <x-coffee-photo :coffee="$coffee" class="size-16 text-xl" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-display text-xl leading-snug font-semibold text-espresso">{{ $coffee->name }}</h3>
                            <p class="text-sm text-muted">{{ $coffee->bean_origin }} · {{ $coffee->brew_method }}</p>
                            <p class="mt-2">
                                <span class="text-2xl font-semibold text-coffee tabular-nums">{{ Format::decimal($recommendation->similarity * 100, 1) }}%</span>
                                <span class="text-sm text-muted">cocok dengan seleramu</span>
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-line px-2 py-4 sm:px-5">
                        <x-radar-chart class="h-64 sm:h-72" label="Seleramu dibanding profil rasa {{ $coffee->name }}" :datasets="[
                            ['label' => 'Seleramu', 'data' => array_values($detail['a']), 'color' => 'coffee'],
                            ['label' => 'Profil kopi', 'data' => array_values($detail['b']), 'color' => 'leaf'],
                        ]" />
                    </div>

                    <div x-data="{ open: false }" class="border-t border-line">
                        <button type="button" @click="open = !open" :aria-expanded="open"
                            class="flex min-h-11 w-full items-center px-4 py-3 text-left text-sm font-semibold text-coffee underline-offset-2 hover:underline sm:px-5"
                            x-text="open ? 'Tutup cara menghitung' : 'Lihat cara menghitung'">Lihat cara menghitung</button>
                        <div x-show="open" x-cloak class="space-y-3 px-4 pb-5 text-sm sm:px-5">
                            <p class="text-muted">
                                Skor dihitung dengan <em>Weighted Cosine Similarity</em> antara vektor seleramu (a) dan profil kopi (b),
                                memakai bobot segmen {{ $respondent->segment->name }} (w):
                                sim = Σ(w·a·b) / (√Σ(w·a²) · √Σ(w·b²)).
                            </p>
                            <x-table>
                                <x-slot:head>
                                    <th>Atribut</th>
                                    <th class="text-right">a</th>
                                    <th class="text-right">b</th>
                                    <th class="text-right">w</th>
                                    <th class="text-right">w·a·b</th>
                                </x-slot:head>
                                @foreach ($attributeLabels as $attribute => $label)
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td class="text-right tabular-nums">{{ $detail['a'][$attribute] }}</td>
                                        <td class="text-right tabular-nums">{{ Format::decimal($detail['b'][$attribute]) }}</td>
                                        <td class="text-right tabular-nums">{{ Format::decimal($detail['w'][$attribute], 4) }}</td>
                                        <td class="text-right tabular-nums">{{ Format::decimal($detail['terms'][$attribute], 4) }}</td>
                                    </tr>
                                @endforeach
                            </x-table>
                            <dl class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 tabular-nums">
                                <dt class="text-muted">Pembilang Σ(w·a·b)</dt>
                                <dd class="text-right">{{ Format::decimal($detail['numerator'], 4) }}</dd>
                                <dt class="text-muted">√Σ(w·a²)</dt>
                                <dd class="text-right">{{ Format::decimal($detail['root_a'], 4) }}</dd>
                                <dt class="text-muted">√Σ(w·b²)</dt>
                                <dd class="text-right">{{ Format::decimal($detail['root_b'], 4) }}</dd>
                                <dt class="text-muted">Penyebut</dt>
                                <dd class="text-right">{{ Format::decimal($detail['denominator'], 4) }}</dd>
                                <dt class="font-semibold text-espresso">Hasil</dt>
                                <dd class="text-right font-semibold text-espresso">{{ Format::decimal($detail['similarity'], 4) }}</dd>
                            </dl>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($hasAnsweredSatisfaction)
            <x-alert :icon="false" class="mt-8">Kuesioner kepuasanmu sudah terkirim. Terima kasih!</x-alert>
        @else
            <p class="mt-8 text-base text-espresso">Sudah mencicipi kopi pilihanmu? Ceritakan pendapatmu lewat kuesioner singkat.</p>
        @endif

        @unless ($hasAnsweredSatisfaction)
            <x-slot:footer>
                <x-button size="lg" :href="route('respondent.satisfaction')" class="flex-1 md:flex-none">Saya sudah mencoba kopinya</x-button>
            </x-slot:footer>
        @endunless
    </x-respondent-card>
</x-layouts::public>
