<x-layouts::public title="Terima kasih">
    <div class="mx-auto max-w-280 px-4 pt-6 pb-18 sm:px-6">
        <x-respondent-heading title="Terima kasih sudah ikut membantu"
            subtitle="Jawabanmu sudah kami terima dan akan dipakai untuk penelitian ini. Selamat menikmati kopinya." />

        @if ($respondent)
            <dl class="mt-7 inline-flex overflow-hidden rounded-[12px] border border-night-line">
                <div class="px-5.5 py-3.5">
                    <dt class="text-xs text-night-muted">Kode responden</dt>
                    <dd class="mt-0.5 text-xl font-extrabold tabular-nums">{{ $respondent->code }}</dd>
                </div>
            </dl>
            <p class="mt-4 max-w-160 text-[15px] leading-[1.55] text-night-photo">
                Perangkat ini dipakai bergantian? Tekan <strong class="text-night-text">Mulai untuk responden baru</strong> agar orang
                berikutnya mulai dari awal. Hasilmu tetap tersimpan dan bisa dibuka lagi dengan kode di atas.
            </p>
        @endif

        <x-respondent-actions class="border-t border-night-line pt-7">
            <x-slot:back>
                <span class="flex flex-wrap gap-x-6">
                    @if ($respondent)
                        <x-respondent-button variant="link" :href="route('respondent.result')">Lihat hasilku lagi</x-respondent-button>
                    @endif
                    <x-respondent-button variant="link" :href="route('home')">Ke beranda</x-respondent-button>
                </span>
            </x-slot:back>
            @if ($respondent)
                <x-respondent-restart />
            @else
                <x-respondent-button :href="route('respondent.profile')">Mulai kuesioner</x-respondent-button>
            @endif
        </x-respondent-actions>
    </div>
</x-layouts::public>
