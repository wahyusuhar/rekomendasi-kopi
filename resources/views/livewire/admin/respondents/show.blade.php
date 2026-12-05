@use('App\Support\Format')

@php
    $attributeLabels = config('coffee.attributes');
    $scale = config('coffee.satisfaction_scale');
    $profile = [
        'Inisial' => $respondent->initials,
        'Usia' => $respondent->age_range,
        'Jenis kelamin' => $respondent->gender,
        'Pekerjaan' => $respondent->occupation,
        'Frekuensi minum kopi' => $respondent->frequency,
        'Penyajian favorit' => config('coffee.questionnaire_a.serving_preference')[$respondent->serving_preference] ?? $respondent->serving_preference,
        'Jenis biji favorit' => $respondent->bean_preference,
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('admin.respondents.index') }}" class="inline-flex items-center gap-1.5 text-sm text-coffee hover:underline">
            <x-lucide-arrow-left class="size-4" aria-hidden="true" />
            Semua responden
        </a>
        <div class="flex gap-2">
            <x-button variant="secondary" onclick="window.print()">
                <x-lucide-printer class="size-4" aria-hidden="true" />
                Cetak
            </x-button>
            <x-button variant="danger-outline" wire:click="confirmDelete">Hapus responden</x-button>
        </div>
    </div>

    <p class="text-sm text-muted">
        Mengisi pada {{ $respondent->created_at->translatedFormat('j F Y H:i') }} ·
        Kuesioner kepuasan: {{ $respondent->satisfactionAnswers->isEmpty() ? 'belum diisi' : 'sudah diisi' }}
    </p>

    <div class="grid gap-6 lg:grid-cols-2 print:grid-cols-2">
        <x-card title="Bagian A · Profil">
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm">
                @foreach ($profile as $label => $value)
                    <dt class="text-muted">{{ $label }}</dt>
                    <dd class="text-espresso">{{ $value }}</dd>
                @endforeach
            </dl>
        </x-card>

        <x-card title="Bagian B · Preferensi rasa (1–5)">
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm">
                @foreach ($attributeLabels as $attribute => $label)
                    <dt class="text-muted">{{ $label }}</dt>
                    <dd class="tabular-nums text-espresso">{{ $respondent->{$attribute} }}</dd>
                @endforeach
            </dl>
        </x-card>
    </div>

    <x-card title="Segmen">
        <p class="text-base font-semibold text-espresso">{{ $respondent->segment->name }}</p>
        <p class="mt-1 text-sm text-espresso">{{ $respondent->segment_reason }}</p>

        <div class="mt-4">
            <x-table>
                <x-slot:head>
                    <th>Segmen</th>
                    <th class="text-right">Skor</th>
                    <th><span class="sr-only">Terpilih</span></th>
                </x-slot:head>
                @foreach ($respondent->segment_scores as $score)
                    @php $chosen = (int) $score['segment_id'] === (int) $respondent->segment_id; @endphp
                    <tr @class(['font-semibold' => $chosen])>
                        <td>{{ $score['name'] }}</td>
                        <td class="text-right tabular-nums">{{ Format::decimal($score['score'], 4) }}</td>
                        <td>
                            @if ($chosen)
                                <x-badge variant="accent">Terpilih</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>
    </x-card>

    <section class="space-y-3">
        <div>
            <h2 class="text-base font-semibold text-espresso">Similarity semua kopi</h2>
            <p class="text-sm text-muted">
                Weighted Cosine Similarity dengan bobot segmen {{ $respondent->segment->name }}. {{ $topN }} kopi teratas (Top-N) ditampilkan ke responden.
            </p>
        </div>

        <x-table>
            <x-slot:head>
                <th class="text-right">Peringkat</th>
                <th>Kopi</th>
                <th class="text-right">Similarity</th>
                <th class="text-right">Persentase</th>
                <th>Top-N</th>
                @if ($hasMatches)
                    <th>Penilaian responden</th>
                @endif
            </x-slot:head>
            @foreach ($respondent->recommendations as $recommendation)
                <tr wire:key="similarity-{{ $recommendation->id }}" @class(['bg-cream' => $recommendation->is_top])>
                    <td class="text-right tabular-nums">{{ $recommendation->rank }}</td>
                    <td class="font-medium">{{ $recommendation->coffee->name }}</td>
                    <td class="text-right tabular-nums">{{ Format::decimal($recommendation->similarity, 4) }}</td>
                    <td class="text-right tabular-nums">{{ Format::decimal($recommendation->similarity * 100) }}%</td>
                    <td>
                        @if ($recommendation->is_top)
                            <x-badge variant="accent">Top-N</x-badge>
                        @endif
                    </td>
                    @if ($hasMatches)
                        <td>
                            @if ($recommendation->is_match === true)
                                <x-badge variant="success">Cocok</x-badge>
                            @elseif ($recommendation->is_match === false)
                                <x-badge variant="danger">Tidak cocok</x-badge>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-table>
    </section>

    <section class="space-y-3">
        <div>
            <h2 class="text-base font-semibold text-espresso">Langkah perhitungan</h2>
            <p class="text-sm text-muted">sim(a, b) = Σ(w·a·b) / (√Σ(w·a²) · √Σ(w·b²)); a = preferensi responden, b = profil kopi, w = bobot segmen.</p>
        </div>

        <div class="divide-y divide-line rounded-lg border border-line bg-surface">
            @foreach ($respondent->recommendations as $recommendation)
                @php
                    $detail = $recommendation->calculation_detail;
                    $step = $steps[$recommendation->id];
                @endphp
                <div x-data="{ open: false }" wire:key="steps-{{ $recommendation->id }}" class="break-inside-avoid">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                        class="flex w-full items-center justify-between gap-4 px-4 py-3 text-left text-sm">
                        <span>
                            <span class="tabular-nums text-muted">#{{ $recommendation->rank }}</span>
                            <span class="font-medium text-espresso">{{ $recommendation->coffee->name }}</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="tabular-nums text-espresso">{{ Format::decimal($recommendation->similarity, 4) }}</span>
                            <x-lucide-chevron-down class="size-4 text-muted transition-transform duration-150 print:hidden" ::class="open && 'rotate-180'" aria-hidden="true" />
                        </span>
                    </button>

                    <div x-show="open" x-cloak class="space-y-3 px-4 pb-4 print:block!">
                        <x-table>
                            <x-slot:head>
                                <th>Atribut</th>
                                <th class="text-right">a</th>
                                <th class="text-right">b</th>
                                <th class="text-right">w</th>
                                <th class="text-right">w·a·b</th>
                                <th class="text-right">w·a²</th>
                                <th class="text-right">w·b²</th>
                            </x-slot:head>
                            @foreach ($attributeLabels as $attribute => $label)
                                @php $row = $step['rows'][$attribute]; @endphp
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['a'], 0) }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['b'], 4) }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['w'], 4) }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['wab'], 4) }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['waa'], 4) }}</td>
                                    <td class="text-right tabular-nums">{{ Format::decimal($row['wbb'], 4) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-cream font-semibold">
                                <td colspan="4">Jumlah (Σ)</td>
                                <td class="text-right tabular-nums">{{ Format::decimal($step['sum_wab'], 4) }}</td>
                                <td class="text-right tabular-nums">{{ Format::decimal($step['sum_waa'], 4) }}</td>
                                <td class="text-right tabular-nums">{{ Format::decimal($step['sum_wbb'], 4) }}</td>
                            </tr>
                        </x-table>

                        <dl class="grid max-w-md grid-cols-[1fr_auto] gap-x-6 gap-y-1 text-sm tabular-nums">
                            <dt class="text-muted">Pembilang Σ(w·a·b)</dt>
                            <dd class="text-right">{{ Format::decimal($detail['numerator'], 4) }}</dd>
                            <dt class="text-muted">√Σ(w·a²)</dt>
                            <dd class="text-right">{{ Format::decimal($detail['root_a'], 4) }}</dd>
                            <dt class="text-muted">√Σ(w·b²)</dt>
                            <dd class="text-right">{{ Format::decimal($detail['root_b'], 4) }}</dd>
                            <dt class="text-muted">Penyebut √Σ(w·a²) · √Σ(w·b²)</dt>
                            <dd class="text-right">{{ Format::decimal($detail['denominator'], 4) }}</dd>
                            <dt class="font-semibold text-espresso">Similarity</dt>
                            <dd class="text-right font-semibold text-espresso">{{ Format::decimal($detail['similarity'], 4) }}</dd>
                        </dl>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-base font-semibold text-espresso">Kuesioner kepuasan</h2>

        @if ($respondent->satisfactionAnswers->isEmpty())
            <x-empty-state icon="clipboard-list">Responden ini belum mengisi kuesioner kepuasan.</x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th>Kode</th>
                    <th>Aspek</th>
                    <th>Pernyataan</th>
                    <th class="text-right">Skor</th>
                    <th>Jawaban</th>
                </x-slot:head>
                @foreach ($respondent->satisfactionAnswers as $answer)
                    <tr>
                        <td class="font-medium">{{ $answer->questionnaireItem->code }}</td>
                        <td class="whitespace-nowrap">{{ $answer->questionnaireItem->aspect }}</td>
                        <td class="min-w-64">{{ $answer->questionnaireItem->statement }}</td>
                        <td class="text-right tabular-nums">{{ $answer->score }}</td>
                        <td class="whitespace-nowrap">{{ $scale[$answer->score]['label'] ?? '' }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </section>

    @if ($confirmingDelete)
        <x-modal title="Hapus responden">
            <p class="text-sm text-espresso">
                Hapus responden <strong>{{ $respondent->code }}</strong> ({{ $respondent->initials }}) beserta hasil rekomendasi
                dan jawaban kuesioner kepuasannya? Tindakan ini tidak bisa dibatalkan.
            </p>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button variant="danger" wire:click="delete">Hapus</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
