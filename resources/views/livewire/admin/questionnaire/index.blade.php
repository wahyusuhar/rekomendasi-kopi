<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-muted">
            Butir aktif tampil ke responden setelah melihat hasil rekomendasi, dengan skala 1 (Sangat Tidak Setuju)
            sampai 5 (Sangat Setuju).
        </p>
        <x-button wire:click="create">
            <x-lucide-plus class="size-4" aria-hidden="true" />
            Tambah butir
        </x-button>
    </div>

    @if ($items->isEmpty())
        <x-empty-state icon="clipboard-list">Belum ada butir kuesioner kepuasan.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th class="text-right">Urutan</th>
                <th>Kode</th>
                <th>Aspek</th>
                <th>Pernyataan</th>
                <th>Status</th>
                <th class="text-right">Jawaban</th>
                <th><span class="sr-only">Aksi</span></th>
            </x-slot:head>

            @foreach ($items as $item)
                <tr wire:key="item-{{ $item->id }}" @class(['text-muted' => ! $item->is_active])>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <span class="w-6 text-right tabular-nums">{{ $loop->iteration }}</span>
                            <button type="button" wire:click="move({{ $item->id }}, 'up')" @disabled($loop->first)
                                class="rounded-md p-1 text-muted hover:text-coffee disabled:opacity-30">
                                <x-lucide-arrow-up class="size-4" aria-hidden="true" />
                                <span class="sr-only">Naikkan {{ $item->code }}</span>
                            </button>
                            <button type="button" wire:click="move({{ $item->id }}, 'down')" @disabled($loop->last)
                                class="rounded-md p-1 text-muted hover:text-coffee disabled:opacity-30">
                                <x-lucide-arrow-down class="size-4" aria-hidden="true" />
                                <span class="sr-only">Turunkan {{ $item->code }}</span>
                            </button>
                        </div>
                    </td>
                    <td class="font-medium">{{ $item->code }}</td>
                    <td class="whitespace-nowrap">{{ $item->aspect }}</td>
                    <td class="min-w-64">{{ $item->statement }}</td>
                    <td>
                        <x-badge :variant="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    </td>
                    <td class="text-right tabular-nums">{{ $item->satisfaction_answers_count }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <x-button variant="secondary" size="sm" wire:click="toggleActive({{ $item->id }})">
                                {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </x-button>
                            <x-button variant="secondary" size="sm" wire:click="edit({{ $item->id }})">Ubah</x-button>
                            <x-button variant="danger-outline" size="sm" wire:click="confirmDelete({{ $item->id }})">Hapus</x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah butir' : 'Tambah butir'">
            <form id="item-form" wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-[8rem_1fr]">
                    <div>
                        <x-label for="code">Kode</x-label>
                        <x-input wire:model="code" placeholder="K11" required />
                        <x-input-error for="code" />
                    </div>
                    <div>
                        <x-label for="aspect">Aspek</x-label>
                        <x-input wire:model="aspect" list="aspect-options" required />
                        <datalist id="aspect-options">
                            @foreach ($aspects as $aspect)
                                <option value="{{ $aspect }}"></option>
                            @endforeach
                        </datalist>
                        <x-input-error for="aspect" />
                    </div>
                </div>
                <div>
                    <x-label for="statement">Pernyataan</x-label>
                    <x-textarea wire:model="statement" rows="3" required />
                    <x-input-error for="statement" />
                </div>
                <label class="flex items-center gap-2 text-sm text-espresso">
                    <input type="checkbox" wire:model="is_active" class="size-4 accent-coffee">
                    Aktif (tampil ke responden)
                </label>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" form="item-form">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($deleting)
        <x-modal title="Hapus butir kuesioner">
            @if ($deleteBlocker)
                <x-alert variant="warning">{{ $deleteBlocker }}</x-alert>
            @else
                <p class="text-sm text-espresso">Hapus butir <strong>{{ $deleting->code }}</strong>? Tindakan ini tidak bisa dibatalkan.</p>
            @endif

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                @if ($deleteBlocker)
                    @if ($deleting->is_active)
                        <x-button wire:click="toggleActive({{ $deleting->id }})">Nonaktifkan</x-button>
                    @endif
                @else
                    <x-button variant="danger" wire:click="delete">Hapus</x-button>
                @endif
            </x-slot:footer>
        </x-modal>
    @endif
</div>
