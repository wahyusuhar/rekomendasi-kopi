{{-- Modal form nilai 6 atribut per penilai dan konfirmasi hapusnya; dipakai bersama trait EditsAttributeRatings. --}}
@if ($showRatingForm)
    <x-modal :title="$ratingId ? 'Ubah '.$ratingNoun : 'Tambah '.$ratingNoun">
        @if ($raterOptions->isEmpty())
            <x-alert variant="warning">
                Semua penilai sudah memberi nilai di sini. Tambahkan penilai baru di halaman
                <a href="{{ route('admin.raters.index') }}" class="font-semibold underline">Penilai</a> atau ubah nilai yang ada.
            </x-alert>
        @else
            <form id="rating-form" wire:submit="saveRating" class="space-y-4">
                <div>
                    <x-label for="rater_id">Penilai</x-label>
                    <x-select wire:model="rater_id" :options="$raterOptions" :selected="$rater_id" placeholder="Pilih penilai" />
                    <x-input-error for="rater_id" />
                </div>

                <p class="text-sm text-muted">{{ $scaleHint }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (config('coffee.attributes') as $attribute => $label)
                        <x-score-input :model="$attribute" :label="$label" />
                    @endforeach
                </div>
            </form>
        @endif

        <x-slot:footer>
            <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
            @unless ($raterOptions->isEmpty())
                <x-button type="submit" form="rating-form">Simpan</x-button>
            @endunless
        </x-slot:footer>
    </x-modal>
@endif

@if ($deletingRating)
    <x-modal :title="'Hapus '.$ratingNoun">
        <p class="text-sm text-espresso">
            Hapus {{ $ratingNoun }} dari <strong>{{ $deletingRating->rater->name }}</strong>? Tindakan ini tidak bisa dibatalkan.
        </p>

        <x-slot:footer>
            <x-button variant="secondary" wire:click="closeModal">Batal</x-button>
            <x-button variant="danger" wire:click="deleteRating">Hapus</x-button>
        </x-slot:footer>
    </x-modal>
@endif
