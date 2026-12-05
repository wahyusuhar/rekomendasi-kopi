<x-layouts::public>
    <x-respondent-card>
        <x-respondent-heading lead="Cari kopi yang" accent="cocok dengan seleramu" />

        <p class="mt-5 text-base leading-relaxed text-espresso">
            Jawab beberapa pertanyaan singkat tentang kebiasaan minum kopimu, lalu pilih seberapa kuat rasa asam,
            pahit, manis, body, aroma, dan aftertaste yang kamu suka. Dari jawabanmu, kami tunjukkan kopi di sini
            yang rasanya paling dekat dengan seleramu.
        </p>

        <p class="mt-3 text-sm text-muted">
            Jawabanmu dipakai untuk penelitian. Cukup isi inisial, tidak perlu nama lengkap.
        </p>

        <p class="mt-6 border-t border-line pt-4 text-sm text-muted">
            Sudah pernah mengisi dan punya kode responden?
            <a href="{{ route('respondent.resume') }}" class="font-semibold text-coffee underline-offset-2 hover:underline">Lanjutkan dengan kode</a>
        </p>

        <x-slot:footer>
            <x-button :href="route('respondent.profile')" size="lg" class="flex-1 md:flex-none">Mulai</x-button>
        </x-slot:footer>
    </x-respondent-card>
</x-layouts::public>
