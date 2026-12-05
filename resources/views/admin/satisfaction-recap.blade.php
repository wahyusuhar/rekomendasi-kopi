@use('App\Support\Format')

@php
    $overall = $recap['overall'];
    $categoryRanges = collect($categories)->sortBy('min')->values();
@endphp

<x-layouts::admin title="Rekap Kepuasan">
    @if ($overall['item_count'] === 0)
        <x-empty-state icon="clipboard-list">
            Belum ada butir kuesioner kepuasan yang aktif. Aktifkan butir di halaman Kuesioner.
        </x-empty-state>
    @elseif ($overall['respondent_count'] === 0)
        <x-empty-state icon="chart-column">
            Belum ada responden yang mengisi kuesioner kepuasan. Rekap akan muncul setelah kuesioner kepuasan pertama diisi.
        </x-empty-state>
    @else
        <div class="space-y-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-sm text-muted">
                    Dihitung dari {{ $overall['respondent_count'] }} responden yang sudah mengisi kuesioner kepuasan,
                    pada {{ $overall['item_count'] }} butir yang aktif.
                </p>
                <x-button variant="secondary" onclick="window.print()">
                    <x-lucide-printer class="size-4" aria-hidden="true" />
                    Cetak
                </x-button>
            </div>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-espresso">Keseluruhan</h2>
                <dl class="grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-3 lg:grid-cols-6 print:grid-cols-6">
                    @foreach ([
                        'Responden' => $overall['respondent_count'],
                        'Total skor' => number_format($overall['total'], 0, ',', '.'),
                        'Skor maksimal' => number_format($overall['max'], 0, ',', '.'),
                        'Rata-rata' => Format::decimal($overall['mean']),
                        'Indeks' => Format::decimal($overall['index']).'%',
                        'Kategori' => $overall['category'],
                    ] as $label => $value)
                        <div class="bg-surface px-4 py-3">
                            <dt class="text-xs text-muted">{{ $label }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold tabular-nums text-espresso">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-espresso">Per butir</h2>
                <x-table>
                    <x-slot:head>
                        <th>Kode</th>
                        <th>Aspek</th>
                        <th>Pernyataan</th>
                        @foreach ($scale as $value => $option)
                            <th class="text-right" title="{{ $option['label'] }}">{{ $option['short'] }} ({{ $value }})</th>
                        @endforeach
                        <th class="text-right">Total</th>
                        <th class="text-right">Rata-rata</th>
                        <th class="text-right">Indeks</th>
                        <th>Kategori</th>
                    </x-slot:head>
                    @foreach ($recap['items'] as $item)
                        <tr>
                            <td class="font-medium">{{ $item['code'] }}</td>
                            <td class="whitespace-nowrap">{{ $item['aspect'] }}</td>
                            <td class="min-w-64">{{ $item['statement'] }}</td>
                            @foreach ($item['frequencies'] as $frequency)
                                <td class="text-right tabular-nums">{{ $frequency }}</td>
                            @endforeach
                            <td class="text-right tabular-nums">{{ $item['total'] }}</td>
                            <td class="text-right tabular-nums">{{ $item['mean'] === null ? '–' : Format::decimal($item['mean']) }}</td>
                            <td class="text-right tabular-nums">{{ $item['index'] === null ? '–' : Format::decimal($item['index']).'%' }}</td>
                            <td class="whitespace-nowrap">{{ $item['category'] ?? '–' }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </section>

            <section class="space-y-3 break-inside-avoid">
                <h2 class="text-base font-semibold text-espresso">Indeks kepuasan per butir</h2>
                <div class="rounded-lg border border-line bg-surface p-4">
                    <x-bar-chart
                        label="Grafik batang indeks kepuasan per butir"
                        :labels="array_column($recap['items'], 'code')"
                        :data="array_map(fn ($item) => $item['index'] === null ? 0 : round($item['index'], 2), $recap['items'])"
                        :max="100" suffix="%" :decimals="2" />
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-espresso">Per aspek</h2>
                <x-table>
                    <x-slot:head>
                        <th>Aspek</th>
                        <th class="text-right">Butir</th>
                        <th class="text-right">Total skor</th>
                        <th class="text-right">Skor maksimal</th>
                        <th class="text-right">Rata-rata</th>
                        <th class="text-right">Indeks</th>
                        <th>Kategori</th>
                    </x-slot:head>
                    @foreach ($recap['aspects'] as $aspect)
                        <tr>
                            <td class="font-medium">{{ $aspect['aspect'] }}</td>
                            <td class="text-right tabular-nums">{{ $aspect['item_count'] }}</td>
                            <td class="text-right tabular-nums">{{ $aspect['total'] }}</td>
                            <td class="text-right tabular-nums">{{ $aspect['max'] }}</td>
                            <td class="text-right tabular-nums">{{ $aspect['mean'] === null ? '–' : Format::decimal($aspect['mean']) }}</td>
                            <td class="text-right tabular-nums">{{ $aspect['index'] === null ? '–' : Format::decimal($aspect['index']).'%' }}</td>
                            <td class="whitespace-nowrap">{{ $aspect['category'] ?? '–' }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </section>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-espresso">Per segmen</h2>
                <x-table>
                    <x-slot:head>
                        <th>Segmen</th>
                        <th class="text-right">Responden</th>
                        <th class="text-right">Total skor</th>
                        <th class="text-right">Skor maksimal</th>
                        <th class="text-right">Indeks</th>
                        <th>Kategori</th>
                    </x-slot:head>
                    @foreach ($recap['segments'] as $segment)
                        <tr>
                            <td class="font-medium">{{ $segment['name'] }}</td>
                            <td class="text-right tabular-nums">{{ $segment['respondent_count'] }}</td>
                            <td class="text-right tabular-nums">{{ $segment['total'] }}</td>
                            <td class="text-right tabular-nums">{{ $segment['max'] }}</td>
                            <td class="text-right tabular-nums">{{ $segment['index'] === null ? '–' : Format::decimal($segment['index']).'%' }}</td>
                            <td class="whitespace-nowrap">{{ $segment['category'] ?? '–' }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </section>

            @if ($precisionEnabled)
                <section class="space-y-3 break-inside-avoid">
                    <h2 class="text-base font-semibold text-espresso">Precision@K</h2>
                    @if ($recap['precision']['respondent_count'] === 0)
                        <x-empty-state icon="circle-check">Belum ada responden yang menandai kopi Cocok/Tidak cocok.</x-empty-state>
                    @else
                        <dl class="grid max-w-md gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2">
                            <div class="bg-surface px-4 py-3">
                                <dt class="text-xs text-muted">Rata-rata Precision@K</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-espresso">
                                    {{ Format::decimal($recap['precision']['average'], 4) }}
                                    <span class="text-sm font-normal text-muted">({{ Format::decimal($recap['precision']['average'] * 100) }}%)</span>
                                </dd>
                            </div>
                            <div class="bg-surface px-4 py-3">
                                <dt class="text-xs text-muted">Responden yang mengisi</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-espresso">{{ $recap['precision']['respondent_count'] }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>
            @endif

            <section class="break-inside-avoid rounded-lg border border-line bg-surface px-5 py-4 text-sm">
                <h2 class="font-semibold text-espresso">Rumus</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-espresso">
                    <li>Total skor butir = Σ skor semua responden pada butir itu.</li>
                    <li>Skor maksimal = 5 × jumlah responden × jumlah butir.</li>
                    <li>Rata-rata = total skor / (jumlah responden × jumlah butir).</li>
                    <li>Indeks (%) = total skor / (5 × jumlah responden × jumlah butir) × 100.</li>
                    <li>Per butir: jumlah butir = 1. Per aspek: butir dalam aspek itu. Per segmen: responden dalam segmen itu.</li>
                    @if ($precisionEnabled)
                        <li>Precision@K = jumlah kopi yang ditandai cocok / K, dengan K = jumlah kopi Top-N yang ditampilkan ke responden; lalu dirata-rata atas responden yang mengisi.</li>
                    @endif
                </ul>
                <p class="mt-3 font-semibold text-espresso">Kategori indeks</p>
                <ul class="mt-1 grid gap-x-6 gap-y-0.5 text-espresso sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($categoryRanges as $index => $category)
                        @php $next = $categoryRanges[$index + 1] ?? null; @endphp
                        <li class="tabular-nums">
                            {{ Format::decimal($category['min'], 0) }}–{{ $next ? Format::decimal($next['min'] - 0.01) : '100' }}: {{ $category['label'] }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif
</x-layouts::admin>
