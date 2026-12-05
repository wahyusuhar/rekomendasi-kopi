<div>
    <x-progress :step="2" />

    <form wire:submit="submit">
        <x-respondent-card>
            <x-respondent-heading lead="Seleramu" accent="seperti apa?"
                subtitle="Pilih angka 1 sampai 5 untuk tiap rasa: 1 berarti tidak suka atau hampir tidak terasa, 5 berarti sangat suka dan sangat terasa." />

            @if ($unavailable)
                <x-alert variant="warning" :icon="false" class="mt-6">
                    Maaf, rekomendasi belum bisa dibuat karena data kopi untuk selera ini belum lengkap.
                    Jawabanmu tetap tersimpan di perangkat ini. Beri tahu petugas kedai, lalu coba lagi sebentar lagi.
                </x-alert>
            @endif

            <div class="mt-8 space-y-7">
                @foreach ($questions as $attribute => $question)
                    <x-score-input :model="$attribute" :label="$question" size="lg" live
                        low="1 · Tidak suka" high="5 · Sangat suka" />
                @endforeach

                @if ($errors->any())
                    <x-alert variant="danger" :icon="false">Masih ada rasa yang belum dipilih angkanya.</x-alert>
                @endif
            </div>

            <x-slot:footer>
                <x-button variant="secondary" size="lg" :href="route('respondent.profile')" class="md:mr-auto">Kembali</x-button>
                <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="submit" class="flex-1 md:flex-none">
                    <span wire:loading.remove wire:target="submit">Lihat rekomendasi</span>
                    <span wire:loading wire:target="submit">Sedang mencarikan kopi...</span>
                </x-button>
            </x-slot:footer>
        </x-respondent-card>
    </form>
</div>
