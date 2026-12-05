@php
    $attributeLabels = config('coffee.attributes');
    $servingLabels = config('coffee.questionnaire_a.serving_preference');
@endphp

<div class="space-y-4">
    <x-respondent-notice :count="$respondentCount" />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-muted">
            Responden masuk segmen dengan rata-rata atribut penentu tertinggi. Jika seri, dipakai penyajian favorit,
            lalu prioritas terkecil.
        </p>
        <x-button wire:click="create">
            <x-lucide-plus class="size-4" aria-hidden="true" />
            Tambah segmen
        </x-button>
    </div>

    @if ($segments->isEmpty())
        <x-empty-state icon="layers">Belum ada segmen. Tambahkan minimal satu segmen sebelum kuesioner dibuka.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th class="text-right">Prioritas</th>
                <th>Segmen</th>
                <th>Atribut penentu</th>
                <th>Penyajian terkait</th>
                <th class="text-right">Penilai</th>
                <th><span class="sr-only">Aksi</span></th>
            </x-slot:head>

            @foreach ($segments as $segment)
                <tr wire:key="segment-{{ $segment->id }}">
                    <td class="text-right tabular-nums">{{ $segment->priority }}</td>
                    <td>
                        <a href="{{ route('admin.segments.show', $segment) }}" class="font-medium text-espresso hover:text-coffee">{{ $segment->name }}</a>
                        @if ($segment->description)
                            <p class="mt-0.5 max-w-sm text-xs text-muted">{{ $segment->description }}</p>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @foreach ($segment->determinant_attributes as $attribute)
                                <x-badge variant="accent">{{ $attributeLabels[$attribute] ?? $attribute }}</x-badge>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @forelse ($segment->related_servings as $serving)
                                <x-badge>{{ $servingLabels[$serving] ?? $serving }}</x-badge>
                            @empty
                                <span class="text-muted">–</span>
                            @endforelse
                        </div>
                    </td>
                    <td @class(['text-right tabular-nums', 'font-semibold text-warning' => $segment->weight_ratings_count === 0])>
                        {{ $segment->weight_ratings_count }}
                    </td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <x-button variant="secondary" size="sm" :href="route('admin.segments.show', $segment)">Bobot</x-button>
                            <x-button variant="secondary" size="sm" wire:click="edit({{ $segment->id }})">Ubah</x-button>
                            <x-button variant="danger-outline" size="sm" wire:click="confirmDelete({{ $segment->id }})">Hapus</x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($segments->contains('weight_ratings_count', 0))
            <x-alert variant="warning">
                Ada segmen yang belum punya nilai kepentingan. Responden yang masuk segmen itu belum bisa diberi rekomendasi.
            </x-alert>
        @endif
    @endif

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah segmen' : 'Tambah segmen'">
            <form id="segment-form" wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
                    <div>
                        <x-label for="name">Nama segmen</x-label>
                        <x-input wire:model="name" required />
                        <x-input-error for="name" />
                    </div>
                    <div>
                        <x-label for="priority">Prioritas</x-label>
                        <x-input wire:model="priority" type="number" min="1" max="255" inputmode="numeric" required />
                        <x-input-error for="priority" />
                    </div>
                </div>

                <div>
                    <x-label for="description">Gambaran</x-label>
                    <x-textarea wire:model="description" rows="2" />
                    <x-input-error for="description" />
                </div>

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-espresso">Atribut penentu</legend>
                    <p class="mb-2 text-xs text-muted">Skor segmen = rata-rata preferensi responden pada atribut yang dipilih.</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($attributeLabels as $attribute => $label)
                            <label class="flex items-center gap-2 rounded-md border border-line px-3 py-2 text-sm text-espresso has-checked:border-coffee has-checked:bg-coffee/10">
                                <input type="checkbox" wire:model="determinant_attributes" value="{{ $attribute }}" class="size-4 accent-coffee">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error for="determinant_attributes" />
                </fieldset>

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-espresso">Penyajian terkait</legend>
                    <p class="mb-2 text-xs text-muted">Dipakai untuk memecah skor seri berdasarkan penyajian favorit responden.</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($servingLabels as $serving => $label)
                            <label class="flex items-center gap-2 rounded-md border border-line px-3 py-2 text-sm text-espresso has-checked:border-coffee has-checked:bg-coffee/10">
                                <input type="checkbox" wire:model="related_servings" value="{{ $serving }}" class="size-4 accent-coffee">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error for="related_servings" />
                </fieldset>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" form="segment-form">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($deleting)
        <x-modal title="Hapus segmen">
            @if ($deleteBlocker)
                <x-alert variant="danger">{{ $deleteBlocker }}</x-alert>
            @else
                <p class="text-sm text-espresso">
                    Hapus segmen <strong>{{ $deleting->name }}</strong>?
                    @if ($deleting->weight_ratings_count > 0)
                        Nilai kepentingan dari {{ $deleting->weight_ratings_count }} penilai ikut terhapus.
                    @endif
                    Tindakan ini tidak bisa dibatalkan.
                </p>
            @endif

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">{{ $deleteBlocker ? 'Tutup' : 'Batal' }}</x-button>
                @unless ($deleteBlocker)
                    <x-button variant="danger" wire:click="delete">Hapus</x-button>
                @endunless
            </x-slot:footer>
        </x-modal>
    @endif
</div>
