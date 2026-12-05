@use('App\Support\Format')

<x-layouts::admin title="Dashboard">
    <div class="space-y-6">
        <section class="flex items-center gap-4 rounded-lg border border-line bg-surface px-5 py-4 shadow-card sm:gap-6 sm:px-6">
            <x-coffee-cup class="size-20 sm:size-24" />
            <div class="min-w-0">
                <p class="text-lg font-semibold text-espresso">Halo, {{ auth()->user()->name }}</p>
                <p class="mt-1 text-sm text-muted">{{ App\Models\Setting::researchTitle() }}</p>
            </div>
        </section>

        <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ([
                'Kopi' => $coffeeCount,
                'Penilai' => $raterCount,
                'Responden' => $respondentCount,
                'Sudah mengisi kepuasan' => $answeredCount,
            ] as $label => $count)
                <div class="rounded-lg border border-line bg-surface px-5 py-4 shadow-card">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-espresso">{{ number_format($count, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
            <x-card title="Distribusi segmen responden">
                @if ($respondentCount === 0)
                    <x-empty-state icon="users" class="border-0">
                        Belum ada responden. Distribusi segmen akan muncul setelah kuesioner pertama diisi.
                    </x-empty-state>
                @else
                    <x-bar-chart class="h-64" label="Grafik batang jumlah responden per segmen"
                        :labels="$segments->pluck('name')->all()" :data="$segments->pluck('respondents_count')->all()" />
                    <ul class="mt-4 space-y-1 text-sm">
                        @foreach ($segments as $segment)
                            <li class="flex justify-between gap-4">
                                <span class="text-espresso">{{ $segment->name }}</span>
                                <span class="tabular-nums text-muted">
                                    {{ $segment->respondents_count }} responden
                                    ({{ Format::decimal($segment->respondents_count / $respondentCount * 100) }}%)
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Indeks kepuasan keseluruhan">
                @if ($satisfaction['index'] === null)
                    <x-empty-state icon="chart-column" class="border-0">
                        Belum ada responden yang mengisi kuesioner kepuasan.
                    </x-empty-state>
                @else
                    <p class="text-4xl font-semibold tabular-nums text-coffee">{{ Format::decimal($satisfaction['index']) }}%</p>
                    <p class="mt-1 text-base font-semibold text-espresso">{{ $satisfaction['category'] }}</p>
                    <p class="mt-3 text-sm text-muted">
                        Dari {{ $satisfaction['respondent_count'] }} responden pada {{ $satisfaction['item_count'] }} butir aktif.
                    </p>
                    <a href="{{ route('admin.satisfaction.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-coffee hover:underline">
                        Lihat rekap lengkap
                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts::admin>
