@php
    $attributeLabels = config('coffee.attributes');
    $scaleLabels = config('coffee.scale_labels');
    $scale = range(config('coffee.scale.min'), config('coffee.scale.max'));
    $answered = collect(array_keys($questions))->filter(fn ($attribute) => filled($this->{$attribute}))->count();
@endphp

<div>
    <x-respondent-banner :step="2" title="Selera rasamu" image="selera.jpg"
        subtitle="Pilih {{ min($scale) }} sampai {{ max($scale) }} untuk tiap rasa sesuai tingkat rasa yang kamu suka. {{ min($scale) }} berarti hampir tidak terasa, {{ max($scale) }} berarti sangat kuat terasa." />

    <div class="mx-auto max-w-280 px-4 pt-4 pb-18 sm:px-6">
        @if ($educationNote)
            <p class="mt-2 max-w-170 text-sm leading-normal text-night-muted">
                <span class="font-bold text-night-text">Catatan pakar:</span> {{ $educationNote }}
            </p>
        @endif

        @if ($unavailable)
            <x-respondent-alert variant="warning" class="mt-4">
                Maaf, rekomendasi belum bisa dibuat karena data kopi untuk selera ini belum lengkap.
                Jawabanmu tetap tersimpan di perangkat ini. Beri tahu petugas, lalu coba lagi sebentar lagi.
            </x-respondent-alert>
        @endif

        <form wire:submit="submit">
            @foreach ($questions as $attribute => $question)
                <x-choice-group :model="$attribute" :label="$attributeLabels[$attribute]" :hint="$question"
                    :options="array_combine($scale, $scale)" :layout="5" :low="$scaleLabels[$attribute]['low']" :high="$scaleLabels[$attribute]['high']">
                    <x-taste-education :id="$attribute" :education="$education[$attribute]" />
                </x-choice-group>
            @endforeach

            @if ($educationSource)
                <p class="mt-4 text-xs leading-normal text-night-muted">Sumber edukasi: {{ $educationSource }}</p>
            @endif

            @if ($errors->any())
                <x-respondent-alert variant="danger" class="mt-6">Masih ada rasa yang belum dipilih angkanya.</x-respondent-alert>
            @endif

            <x-respondent-actions>
                <x-slot:back>
                    <x-respondent-button variant="link" :href="route('respondent.profile')">Kembali</x-respondent-button>
                </x-slot:back>
                <span class="text-sm text-night-muted">{{ $answered }} dari {{ count($questions) }} terjawab</span>
                <x-respondent-button type="submit" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Lihat rekomendasi</span>
                    <span wire:loading wire:target="submit">Sedang mencarikan kopi...</span>
                </x-respondent-button>
            </x-respondent-actions>
        </form>
    </div>
</div>
