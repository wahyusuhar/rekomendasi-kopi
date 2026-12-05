@php
    $attributeLabels = config('coffee.attributes');
@endphp

<div class="space-y-6">
    <a href="{{ route('admin.coffees.index') }}" class="inline-flex items-center gap-1.5 text-sm text-coffee hover:underline">
        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
        Semua kopi
    </a>

    <x-respondent-notice :count="$respondentCount" />

    <section class="flex flex-col gap-4 rounded-lg border border-line bg-surface p-5 sm:flex-row">
        <x-coffee-photo :coffee="$coffee" class="size-24 text-2xl" />
        <dl class="grid flex-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-muted">Jenis biji &amp; asal</dt>
                <dd class="text-espresso">{{ $coffee->bean_origin }}</dd>
            </div>
            <div>
                <dt class="text-muted">Metode seduh</dt>
                <dd class="text-espresso">{{ $coffee->brew_method }}</dd>
            </div>
            <div>
                <dt class="text-muted">Harga</dt>
                <dd class="tabular-nums text-espresso">{{ $coffee->price !== null ? 'Rp'.App\Support\Format::decimal($coffee->price, 0) : '–' }}</dd>
            </div>
            <div>
                <dt class="text-muted">Catatan</dt>
                <dd class="text-espresso">{{ $coffee->notes ?? '–' }}</dd>
            </div>
            @if ($coffee->description)
                <div class="sm:col-span-2">
                    <dt class="text-muted">Deskripsi</dt>
                    <dd class="text-espresso">{{ $coffee->description }}</dd>
                </div>
            @endif
        </dl>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-espresso">Nilai sensori per penilai</h2>
                <x-button wire:click="createRating">
                    <x-lucide-plus class="size-4" aria-hidden="true" />
                    Tambah nilai
                </x-button>
            </div>

            @if ($ratings->isEmpty())
                <x-empty-state icon="clipboard-list">
                    Belum ada nilai sensori. Kopi ini belum ikut direkomendasikan sampai ada minimal satu nilai.
                </x-empty-state>
            @else
                <x-table>
                    <x-slot:head>
                        <th>Penilai</th>
                        @foreach ($attributeLabels as $label)
                            <th class="text-right">{{ $label }}</th>
                        @endforeach
                        <th><span class="sr-only">Aksi</span></th>
                    </x-slot:head>

                    @foreach ($ratings as $rating)
                        <tr wire:key="rating-{{ $rating->id }}">
                            <td class="font-medium">{{ $rating->rater->name }}</td>
                            @foreach (array_keys($attributeLabels) as $attribute)
                                <td class="text-right tabular-nums">{{ $rating->{$attribute} }}</td>
                            @endforeach
                            <td>
                                <div class="flex justify-end gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="editRating({{ $rating->id }})">Ubah</x-button>
                                    <x-button variant="danger-outline" size="sm" wire:click="confirmDeleteRating({{ $rating->id }})">Hapus</x-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <tr class="bg-cream font-semibold">
                        <td>Rata-rata ({{ $ratings->count() }} penilai)</td>
                        @foreach (array_keys($attributeLabels) as $attribute)
                            <td class="text-right tabular-nums">{{ App\Support\Format::decimal($profile[$attribute]) }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                </x-table>
            @endif
        </section>

        @if ($profile)
            <x-card title="Profil rata-rata">
                <x-radar-chart label="Radar profil rata-rata {{ $coffee->name }}"
                    :datasets="[['label' => 'Profil kopi', 'data' => array_values($profile), 'color' => 'leaf']]" />
            </x-card>
        @endif
    </div>

    @include('livewire.admin.partials.rating-modals', [
        'ratingNoun' => 'nilai sensori',
        'scaleHint' => 'Skala 1 (sangat lemah) sampai 5 (sangat kuat).',
    ])
</div>
