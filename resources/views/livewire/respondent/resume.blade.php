<div class="mx-auto max-w-280 px-4 pt-6 pb-18 sm:px-6">
    <x-respondent-heading title="Lanjutkan dengan kode"
        subtitle="Masukkan kode responden dan inisial yang kamu pakai sebelumnya untuk melihat hasil atau mengisi kuesioner kepuasan." />

    <form wire:submit="open" class="mt-4">
        <x-respondent-question id="code" for="code" label="Kode responden" hint="Tertera di halaman hasil, misalnya R-001.">
            <x-respondent-input wire:model="code" placeholder="Contoh: R-001" autocomplete="off" autocapitalize="characters"
                class="uppercase placeholder:normal-case sm:max-w-65" />
            <x-respondent-error for="code" />
        </x-respondent-question>

        <x-respondent-question id="initials" for="initials" label="Inisial" hint="Inisial yang kamu isi saat mengisi kuesioner.">
            <x-respondent-input wire:model="initials" maxlength="10" placeholder="Contoh: NA" autocomplete="off" autocapitalize="characters"
                class="uppercase placeholder:normal-case sm:max-w-65" />
            <x-respondent-error for="initials" />
        </x-respondent-question>

        <x-respondent-actions>
            <x-slot:back>
                <span class="text-[15px] text-night-muted">
                    Belum pernah mengisi?
                    <a href="{{ route('respondent.profile') }}" class="font-semibold text-night-caramel underline underline-offset-4">Mulai dari awal</a>.
                </span>
            </x-slot:back>
            <x-respondent-button type="submit" wire:loading.attr="disabled" wire:target="open">Buka hasilku</x-respondent-button>
        </x-respondent-actions>
    </form>
</div>
