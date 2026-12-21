<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Barista atau pakar yang menilai profil sensori kopi dan kepentingan atribut tiap segmen.</p>
        <x-button wire:click="create">
            <x-lucide-plus class="size-4" aria-hidden="true" />
            Tambah penilai
        </x-button>
    </div>

    @if ($raters->isEmpty())
        <x-empty-state icon="user-check">Belum ada penilai. Tambahkan penilai sebelum mengisi nilai kopi dan segmen.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>Nama</th>
                <th>Instansi / Tempat Kerja</th>
                <th>Jabatan</th>
                <th class="text-right">Pengalaman</th>
                <th>Sertifikasi</th>
                <th>Tanggal penilaian</th>
                <th class="text-right">Kopi dinilai</th>
                <th class="text-right">Segmen dinilai</th>
                <th><span class="sr-only">Aksi</span></th>
            </x-slot:head>

            @foreach ($raters as $rater)
                <tr wire:key="rater-{{ $rater->id }}">
                    <td class="font-medium">{{ $rater->name }}</td>
                    <td>{{ $rater->shop ?? '–' }}</td>
                    <td>{{ $rater->position ?? '–' }}</td>
                    <td class="text-right tabular-nums">{{ $rater->experience_years !== null ? $rater->experience_years.' tahun' : '–' }}</td>
                    <td>{{ $rater->certification ?? '–' }}</td>
                    <td class="whitespace-nowrap">{{ $rater->assessed_at?->translatedFormat('j F Y') ?? '–' }}</td>
                    <td class="text-right tabular-nums">{{ $rater->sensory_ratings_count }}</td>
                    <td class="text-right tabular-nums">{{ $rater->weight_ratings_count }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <x-button variant="secondary" size="sm" wire:click="edit({{ $rater->id }})">Ubah</x-button>
                            <x-button variant="danger-outline" size="sm" wire:click="confirmDelete({{ $rater->id }})">Hapus</x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah penilai' : 'Tambah penilai'">
            <form id="rater-form" wire:submit="save" class="space-y-4">
                <div>
                    <x-label for="name">Nama</x-label>
                    <x-input wire:model="name" required />
                    <x-input-error for="name" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="shop">Instansi / Tempat Kerja</x-label>
                        <x-input wire:model="shop" />
                        <x-input-error for="shop" />
                    </div>
                    <div>
                        <x-label for="position">Jabatan</x-label>
                        <x-input wire:model="position" placeholder="Barista, Head Barista, Q Grader" />
                        <x-input-error for="position" />
                    </div>
                    <div>
                        <x-label for="experience_years">Pengalaman (tahun)</x-label>
                        <x-input wire:model="experience_years" type="number" min="0" max="80" inputmode="numeric" />
                        <x-input-error for="experience_years" />
                    </div>
                    <div>
                        <x-label for="assessed_at">Tanggal penilaian</x-label>
                        <x-input wire:model="assessed_at" type="date" />
                        <x-input-error for="assessed_at" />
                    </div>
                </div>
                <div>
                    <x-label for="certification">Sertifikasi</x-label>
                    <x-input wire:model="certification" />
                    <x-input-error for="certification" />
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" form="rater-form">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($deleting)
        <x-modal title="Hapus penilai">
            @if ($deleteBlocker)
                <x-alert variant="danger">{{ $deleteBlocker }}</x-alert>
            @else
                <p class="text-sm text-espresso">Hapus penilai <strong>{{ $deleting->name }}</strong>? Tindakan ini tidak bisa dibatalkan.</p>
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
