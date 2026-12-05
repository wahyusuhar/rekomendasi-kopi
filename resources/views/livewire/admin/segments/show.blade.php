@php
    $attributeLabels = config('coffee.attributes');
@endphp

<div class="space-y-6">
    <a href="{{ route('admin.segments.index') }}" class="inline-flex items-center gap-1.5 text-sm text-coffee hover:underline">
        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
        Semua segmen
    </a>

    <x-respondent-notice :count="$respondentCount" />

    @if ($segment->description)
        <p class="max-w-2xl text-sm text-muted">{{ $segment->description }}</p>
    @endif

    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-espresso">Nilai kepentingan per penilai</h2>
                <p class="text-sm text-muted">Bobot w<sub>i</sub> = rata-rata nilai<sub>i</sub> / Σ rata-rata nilai, sehingga Σw = 1.</p>
            </div>
            <x-button wire:click="createRating">
                <x-lucide-plus class="size-4" aria-hidden="true" />
                Tambah nilai
            </x-button>
        </div>

        @if ($ratings->isEmpty())
            <x-empty-state icon="clipboard-list">
                Belum ada nilai kepentingan. Responden yang masuk segmen ini belum bisa diberi rekomendasi.
            </x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th>Penilai</th>
                    @foreach ($attributeLabels as $label)
                        <th class="text-right">{{ $label }}</th>
                    @endforeach
                    <th class="text-right">Total</th>
                    <th><span class="sr-only">Aksi</span></th>
                </x-slot:head>

                @foreach ($ratings as $rating)
                    <tr wire:key="rating-{{ $rating->id }}">
                        <td class="font-medium">{{ $rating->rater->name }}</td>
                        @foreach (array_keys($attributeLabels) as $attribute)
                            <td class="text-right tabular-nums">{{ $rating->{$attribute} }}</td>
                        @endforeach
                        <td class="text-right tabular-nums text-muted">{{ array_sum(App\Support\AttributeVector::from($rating)) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <x-button variant="secondary" size="sm" wire:click="editRating({{ $rating->id }})">Ubah</x-button>
                                <x-button variant="danger-outline" size="sm" wire:click="confirmDeleteRating({{ $rating->id }})">Hapus</x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <tr class="bg-cream">
                    <td class="font-semibold">Rata-rata ({{ $ratings->count() }} penilai)</td>
                    @foreach ($average as $value)
                        <td class="text-right tabular-nums">{{ App\Support\Format::decimal($value) }}</td>
                    @endforeach
                    <td class="text-right tabular-nums">{{ App\Support\Format::decimal(array_sum($average)) }}</td>
                    <td></td>
                </tr>
                <tr class="bg-cream font-semibold">
                    <td>Bobot (w)</td>
                    @foreach ($weights as $weight)
                        <td class="text-right tabular-nums">{{ App\Support\Format::decimal($weight, 4) }}</td>
                    @endforeach
                    <td class="text-right tabular-nums">{{ App\Support\Format::decimal(array_sum($weights), 4) }}</td>
                    <td></td>
                </tr>
            </x-table>
        @endif
    </section>

    @include('livewire.admin.partials.rating-modals', [
        'ratingNoun' => 'nilai kepentingan',
        'scaleHint' => 'Seberapa penting tiap atribut bagi segmen ini: 1 (tidak penting) sampai 5 (sangat penting).',
    ])
</div>
