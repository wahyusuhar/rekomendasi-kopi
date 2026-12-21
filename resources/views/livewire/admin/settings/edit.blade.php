<div class="max-w-2xl space-y-4">
    <x-respondent-notice :count="$respondentCount" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-label for="research_title">Judul penelitian</x-label>
                <x-textarea wire:model="research_title" rows="3" />
                <p class="mt-1.5 text-xs text-muted">Tampil di bagian atas halaman responden. Jika dikosongkan, dipakai "{{ $appName }}".</p>
                <x-input-error for="research_title" />
            </div>

            <div>
                <x-label for="top_n">Jumlah rekomendasi (Top-N)</x-label>
                <x-input wire:model="top_n" type="number" min="1" :max="max(1, $profiledCoffeeCount)" inputmode="numeric" class="max-w-32" required />
                <p class="mt-1.5 text-xs text-muted">
                    Antara 1 dan {{ $profiledCoffeeCount }} (jumlah kopi yang sudah punya nilai sensori).
                </p>
                <x-input-error for="top_n" />
            </div>

            <div class="flex justify-end border-t border-line pt-4">
                <x-button type="submit">Simpan pengaturan</x-button>
            </div>
        </form>
    </x-card>
</div>
