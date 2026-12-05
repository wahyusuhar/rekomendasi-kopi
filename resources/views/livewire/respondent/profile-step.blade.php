<div>
    <x-progress :step="1" />

    <form wire:submit="next">
        <x-respondent-card>
            @if ($previous)
                <x-alert variant="warning" :icon="false" class="mb-6">
                    <p>Di perangkat ini sudah ada hasil dengan kode <strong>{{ $previous->code }}</strong>.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-button size="sm" :href="route('respondent.result')">Lihat hasil itu</x-button>
                        <x-button size="sm" variant="secondary" wire:click="startOver">Saya responden baru</x-button>
                    </div>
                </x-alert>
            @endif

            <x-respondent-heading lead="Kenalan" accent="dulu, yuk" subtitle="Pilih jawaban yang paling sesuai denganmu." />

            <div class="mt-8 space-y-7">
                <div>
                    <x-label for="initials" class="mb-2.5 text-base font-semibold">Inisial namamu</x-label>
                    <x-input wire:model.blur="initials" maxlength="10" autocomplete="off" autocapitalize="characters"
                        placeholder="Contoh: NA" class="min-h-12 text-base uppercase placeholder:normal-case sm:max-w-56" />
                    <p class="mt-1.5 text-sm text-muted">Cukup inisial. Nanti dipakai bersama kode responden untuk membuka hasilmu lagi.</p>
                    <x-input-error for="initials" />
                </div>

                <x-choice-group model="age_range" label="Berapa usiamu?" :options="array_combine($options['age'], $options['age'])" :columns="2" />
                <x-choice-group model="gender" label="Jenis kelamin" :options="array_combine($options['gender'], $options['gender'])" :columns="2" />
                <x-choice-group model="occupation" label="Kesibukanmu sehari-hari" :options="array_combine($options['occupation'], $options['occupation'])" :columns="2" />
                <x-choice-group model="frequency" label="Seberapa sering kamu minum kopi?" :options="array_combine($options['frequency'], $options['frequency'])" />
                <x-choice-group model="serving_preference" label="Kopi seperti apa yang paling sering kamu pesan?" :options="$options['serving_preference']" />
                <x-choice-group model="bean_preference" label="Jenis biji kopi favoritmu" :options="array_combine($options['bean_preference'], $options['bean_preference'])" :columns="2" />

                @if ($errors->any())
                    <x-alert variant="danger" :icon="false">Masih ada yang belum diisi. Cek lagi bagian yang ditandai merah.</x-alert>
                @endif
            </div>

            <x-slot:footer>
                <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="next" class="flex-1 md:flex-none">Selanjutnya</x-button>
            </x-slot:footer>
        </x-respondent-card>
    </form>
</div>
