<div class="space-y-4">
    <x-respondent-notice :count="$respondentCount" />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Profil = rata-rata nilai semua penilai. Kopi tanpa nilai tidak ikut direkomendasikan.</p>
        <x-button wire:click="create">
            <x-lucide-plus class="size-4" aria-hidden="true" />
            Tambah kopi
        </x-button>
    </div>

    @if ($coffees->isEmpty())
        <x-empty-state icon="coffee">Belum ada kopi. Tambahkan kopi lalu isi nilai sensorinya di halaman detail.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>Kopi</th>
                <th>Jenis &amp; asal</th>
                <th>Metode seduh</th>
                <th class="text-right">Penilai</th>
                @foreach (config('coffee.attributes') as $label)
                    <th class="text-right">{{ $label }}</th>
                @endforeach
                <th><span class="sr-only">Aksi</span></th>
            </x-slot:head>

            @foreach ($coffees as ['coffee' => $coffee, 'profile' => $profile])
                <tr wire:key="coffee-{{ $coffee->id }}">
                    <td>
                        <a href="{{ route('admin.coffees.show', $coffee) }}" class="flex items-center gap-3 font-medium text-espresso hover:text-coffee">
                            <x-coffee-photo :coffee="$coffee" class="size-9 text-sm" />
                            <span>{{ $coffee->name }}</span>
                        </a>
                    </td>
                    <td>{{ $coffee->bean_origin }}</td>
                    <td class="whitespace-nowrap">{{ $coffee->brew_method }}</td>
                    <td class="text-right tabular-nums">{{ $coffee->sensoryRatings->count() }}</td>
                    @foreach (array_keys(config('coffee.attributes')) as $attribute)
                        <td class="text-right tabular-nums">{{ $profile ? App\Support\Format::decimal($profile[$attribute]) : '–' }}</td>
                    @endforeach
                    <td>
                        <div class="flex justify-end gap-2">
                            <x-button variant="secondary" size="sm" :href="route('admin.coffees.show', $coffee)">Detail</x-button>
                            <x-button variant="secondary" size="sm" wire:click="edit({{ $coffee->id }})">Ubah</x-button>
                            <x-button variant="danger-outline" size="sm" wire:click="confirmDelete({{ $coffee->id }})">Hapus</x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah kopi' : 'Tambah kopi'">
            <form id="coffee-form" wire:submit="save" class="space-y-4">
                <div>
                    <x-label for="name">Nama kopi</x-label>
                    <x-input wire:model="name" required />
                    <x-input-error for="name" />
                </div>
                <div>
                    <x-label for="bean_origin">Jenis biji &amp; asal</x-label>
                    <x-input wire:model="bean_origin" placeholder="Arabika Gayo" required />
                    <x-input-error for="bean_origin" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="brew_method">Metode seduh</x-label>
                        <x-input wire:model="brew_method" placeholder="Saring / Tubruk" required />
                        <x-input-error for="brew_method" />
                    </div>
                    <div>
                        <x-label for="price">Harga (Rp, opsional)</x-label>
                        <x-input wire:model="price" type="number" min="0" step="500" inputmode="numeric" />
                        <x-input-error for="price" />
                    </div>
                </div>
                <div>
                    <x-label for="notes">Catatan</x-label>
                    <x-textarea wire:model="notes" rows="2" />
                    <x-input-error for="notes" />
                </div>
                <div>
                    <x-label for="description">Deskripsi (opsional)</x-label>
                    <x-textarea wire:model="description" />
                    <x-input-error for="description" />
                </div>

                <div>
                    <x-label for="photo">Foto (opsional, maks. 2 MB, JPG/PNG/WebP)</x-label>
                    <div class="flex items-center gap-4">
                        @if ($photo && ! $errors->has('photo'))
                            <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto" class="size-16 rounded-md border border-line object-cover">
                        @elseif ($editing && ! $removePhoto)
                            <x-coffee-photo :coffee="$editing" class="size-16 text-lg" />
                        @endif
                        <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border file:border-line file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-espresso hover:file:border-coffee">
                    </div>
                    <p wire:loading wire:target="photo" class="mt-1.5 text-sm text-muted">Mengunggah foto...</p>
                    <x-input-error for="photo" />
                    @if ($editing?->photo_path && ! $photo)
                        <label class="mt-2 flex items-center gap-2 text-sm text-espresso">
                            <input type="checkbox" wire:model.live="removePhoto" class="size-4 accent-coffee">
                            Hapus foto sekarang
                        </label>
                    @endif
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" form="coffee-form" wire:loading.attr="disabled" wire:target="photo,save">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($deleting)
        <x-modal title="Hapus kopi">
            @if ($deleteBlocker)
                <x-alert variant="danger">{{ $deleteBlocker }}</x-alert>
            @else
                <p class="text-sm text-espresso">
                    Hapus <strong>{{ $deleting->name }}</strong>?
                    @if ($deleting->sensory_ratings_count > 0)
                        Nilai sensori dari {{ $deleting->sensory_ratings_count }} penilai ikut terhapus.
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
