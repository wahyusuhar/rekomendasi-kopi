<div class="space-y-4">
    <div class="flex justify-end">
        <x-button variant="secondary" :href="route('admin.respondents.export')">
            <x-lucide-file-spreadsheet class="size-4" aria-hidden="true" />
            Export Excel
        </x-button>
    </div>

    @if ($totalCount === 0)
        <x-empty-state icon="users">
            Belum ada responden. Data akan muncul setelah kuesioner pertama diisi.
        </x-empty-state>
    @else
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-56">
                <x-label for="search">Cari kode atau inisial</x-label>
                <x-input wire:model.live.debounce.300ms="search" placeholder="R-001 atau inisial" autocomplete="off" />
            </div>
            <div class="w-full sm:w-48">
                <x-label for="segment">Segmen</x-label>
                <x-select wire:model.live="segment" placeholder="Semua segmen" :options="$segments->pluck('name', 'id')" />
            </div>
            <div class="w-full sm:w-48">
                <x-label for="status">Kuesioner kepuasan</x-label>
                <x-select wire:model.live="status" placeholder="Semua status" :options="['sudah' => 'Sudah mengisi', 'belum' => 'Belum mengisi']" />
            </div>
            @if ($filtered)
                <x-button variant="secondary" wire:click="resetFilters">Hapus filter</x-button>
            @endif
            <x-button variant="danger-outline" wire:click="confirmDeleteAll" class="sm:ml-auto">
                <x-lucide-trash-2 class="size-4" aria-hidden="true" />
                Hapus semua responden
            </x-button>
        </div>

        @if ($respondents->isEmpty())
            <x-empty-state icon="search">Tidak ada responden yang cocok dengan pencarian atau filter ini.</x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th>Kode</th>
                    <th>Inisial</th>
                    <th>Segmen</th>
                    <th>Kopi peringkat 1</th>
                    <th>Kuesioner kepuasan</th>
                    <th>Tanggal</th>
                    <th><span class="sr-only">Aksi</span></th>
                </x-slot:head>

                @foreach ($respondents as $respondent)
                    <tr wire:key="respondent-{{ $respondent->id }}">
                        <td class="font-medium tabular-nums">
                            <a href="{{ route('admin.respondents.show', $respondent) }}" class="text-coffee hover:underline">{{ $respondent->code }}</a>
                        </td>
                        <td>{{ $respondent->initials }}</td>
                        <td>{{ $respondent->segment->name }}</td>
                        <td>{{ $respondent->recommendations->first()?->coffee->name ?? '–' }}</td>
                        <td>
                            <x-badge :variant="$respondent->satisfaction_answers_exists ? 'success' : 'neutral'">
                                {{ $respondent->satisfaction_answers_exists ? 'Sudah' : 'Belum' }}
                            </x-badge>
                        </td>
                        <td class="whitespace-nowrap tabular-nums text-muted">{{ $respondent->created_at->translatedFormat('j M Y H:i') }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <x-button variant="secondary" size="sm" :href="route('admin.respondents.show', $respondent)">Detail</x-button>
                                <x-button variant="danger-outline" size="sm" wire:click="confirmDelete({{ $respondent->id }})">Hapus</x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            {{ $respondents->links('partials.pagination') }}
        @endif
    @endif

    @if ($deleting)
        <x-modal title="Hapus responden">
            <p class="text-sm text-espresso">
                Hapus responden <strong>{{ $deleting->code }}</strong> ({{ $deleting->initials }}) beserta hasil rekomendasi
                dan jawaban kuesioner kepuasannya? Tindakan ini tidak bisa dibatalkan.
            </p>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button variant="danger" wire:click="delete">Hapus</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($confirmingDeleteAll)
        <x-modal title="Hapus semua responden">
            <form id="delete-all-form" wire:submit="deleteAll" class="space-y-4">
                <x-alert variant="warning">
                    Semua {{ $totalCount }} responden beserta hasil rekomendasi dan jawaban kuesioner kepuasannya akan dihapus.
                    Pakai ini untuk membersihkan data percobaan sebelum pengujian asli. Kode responden berikutnya mulai lagi dari R-001.
                </x-alert>
                <div>
                    <x-label for="deleteAllConfirmation">Ketik <strong>{{ $this::DELETE_ALL_PHRASE }}</strong> untuk melanjutkan</x-label>
                    <x-input wire:model="deleteAllConfirmation" autocomplete="off" />
                    <x-input-error for="deleteAllConfirmation" />
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" form="delete-all-form" variant="danger">Hapus semua</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
