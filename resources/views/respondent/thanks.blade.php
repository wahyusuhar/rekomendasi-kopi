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
        @endif

        <x-respondent-actions class="border-t border-night-line pt-7">
            <x-slot:back>
                @if ($respondent)
                    <x-respondent-button variant="link" :href="route('respondent.result')">Lihat hasilku lagi</x-respondent-button>
                @endif
            </x-slot:back>
            <x-respondent-button :href="route('home')">Ke beranda</x-respondent-button>
        </x-respondent-actions>
    </div>
</x-layouts::public>
