<x-layouts::public title="Terima kasih">
    <x-respondent-card>
        <x-respondent-heading lead="Terima kasih" accent="sudah ikut membantu" />

        <p class="mt-4 text-base text-espresso">
            Jawabanmu sudah kami terima dan akan dipakai untuk penelitian ini. Selamat menikmati kopinya.
        </p>

        @if ($respondent)
            <p class="mt-4 text-sm text-muted">Kode respondenmu: <strong class="tabular-nums text-espresso">{{ $respondent->code }}</strong></p>
        @endif

        <x-slot:footer>
            @if ($respondent)
                <x-button variant="secondary" size="lg" :href="route('respondent.result')" class="w-full md:mr-auto md:w-auto">Lihat hasilku lagi</x-button>
            @endif
            <x-button size="lg" :href="route('home')" class="order-first w-full md:order-none md:w-auto">Ke beranda</x-button>
        </x-slot:footer>
    </x-respondent-card>
</x-layouts::public>
