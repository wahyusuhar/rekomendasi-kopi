@php
    $fields = [$initials, $age_range, $gender, $occupation, $frequency, $serving_preference, $bean_preference];
    $answered = collect($fields)->filter(fn ($value) => trim($value) !== '')->count();
@endphp

<div>
    <x-respondent-banner :step="1" title="Tentang kamu" image="profil.jpg"
        subtitle="Dipakai untuk mengenali kelompok peminum kopi, bukan untuk menilai." />

    <div class="mx-auto max-w-280 px-4 pt-4 pb-18 sm:px-6">
        @if ($previous)
            <x-respondent-alert class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <span>Di perangkat ini sudah ada hasil dengan kode <strong class="text-night-text">{{ $previous->code }}</strong>.</span>
                <span class="flex flex-wrap gap-x-4.5 gap-y-2 font-semibold">
                    <a href="{{ route('respondent.result') }}" class="text-night-caramel underline underline-offset-4">Lihat hasil itu</a>
                    <button type="button" wire:click="startOver" class="text-night-text underline underline-offset-4">Mulai untuk responden baru</button>
                </span>
            </x-respondent-alert>
        @endif

        <form wire:submit="next">
            <x-respondent-question id="initials" for="initials" label="Inisial namamu"
                hint="Cukup inisial. Dipakai bersama kode responden untuk membuka hasilmu lagi.">
                <x-respondent-input wire:model.blur="initials" maxlength="10" autocomplete="off" autocapitalize="characters"
                    placeholder="Contoh: NA" class="uppercase placeholder:normal-case sm:max-w-65" />
                <x-respondent-error for="initials" />
            </x-respondent-question>

            <x-choice-group model="age_range" label="Berapa usiamu?" :options="array_combine($options['age'], $options['age'])" :layout="5" />
            <x-choice-group model="gender" label="Jenis kelamin" :options="array_combine($options['gender'], $options['gender'])" :layout="2" />
            <x-choice-group model="occupation" label="Kesibukanmu sehari-hari" :options="array_combine($options['occupation'], $options['occupation'])" :layout="4" />
            <x-choice-group model="frequency" label="Seberapa sering kamu minum kopi?" :options="array_combine($options['frequency'], $options['frequency'])" :layout="2" />
            <x-choice-group model="serving_preference" label="Kopi seperti apa yang paling sering kamu pesan?" hint="Pilih satu."
                :options="$options['serving_preference']" layout="list" />
            <x-choice-group model="bean_preference" label="Jenis biji kopi favoritmu" :options="array_combine($options['bean_preference'], $options['bean_preference'])" :layout="4" />

            @if ($errors->any())
                <x-respondent-alert variant="danger" class="mt-6">Masih ada yang belum diisi. Cek lagi bagian yang ditandai merah.</x-respondent-alert>
            @endif

            <x-respondent-actions>
                <x-slot:back>
                    <x-respondent-button variant="link" :href="route('home')">Kembali</x-respondent-button>
                </x-slot:back>
                <span class="text-sm text-night-muted">{{ $answered }} dari {{ count($fields) }} terjawab</span>
                <x-respondent-button type="submit" wire:loading.attr="disabled" wire:target="next">Selanjutnya</x-respondent-button>
            </x-respondent-actions>
        </form>
    </div>
</div>
