<form wire:submit="open">
    <x-respondent-card>
        <x-respondent-heading lead="Lanjutkan" accent="dengan kode"
            subtitle="Masukkan kode responden dan inisial yang kamu pakai sebelumnya untuk melihat hasil atau mengisi kuesioner kepuasan." />

        <div class="mt-8 space-y-5 md:max-w-sm">
            <div>
                <x-label for="code" class="mb-2.5 text-base font-semibold">Kode responden</x-label>
                <x-input wire:model="code" placeholder="Contoh: R-001" autocomplete="off" autocapitalize="characters"
                    class="min-h-12 text-base uppercase placeholder:normal-case" />
                <x-input-error for="code" />
            </div>
            <div>
                <x-label for="initials" class="mb-2.5 text-base font-semibold">Inisial</x-label>
                <x-input wire:model="initials" maxlength="10" placeholder="Contoh: NA" autocomplete="off" autocapitalize="characters"
                    class="min-h-12 text-base uppercase placeholder:normal-case" />
                <x-input-error for="initials" />
            </div>
        </div>

        <p class="mt-6 text-sm text-muted">
            Belum pernah mengisi?
            <a href="{{ route('respondent.profile') }}" class="font-semibold text-coffee underline-offset-2 hover:underline">Mulai dari awal</a>.
        </p>

        <x-slot:footer>
            <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="open" class="flex-1 md:flex-none">Buka hasilku</x-button>
        </x-slot:footer>
    </x-respondent-card>
</form>
