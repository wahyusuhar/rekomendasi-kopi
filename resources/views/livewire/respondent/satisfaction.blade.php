@php
    $showMatches = $precisionEnabled && $recommendations->isNotEmpty();
    $total = $items->count() + ($showMatches ? $recommendations->count() : 0);
@endphp

<div>
    <x-respondent-banner :step="4" title="Bagaimana pendapatmu?" image="kepuasan.jpg"
        subtitle="Setelah mencoba kopi rekomendasinya, pilih seberapa setuju kamu dengan tiap pernyataan." />

    <div class="mx-auto max-w-280 px-4 pt-4 pb-18 sm:px-6">
        <dl class="mt-2 grid grid-cols-5 gap-2 rounded-[12px] border border-night-line bg-night-surface px-2 py-3.5 text-center text-[13px] sm:px-4">
            @foreach ($scale as $option)
                <div class="min-w-0">
                    <dt class="font-bold">{{ $option['short'] }}</dt>
                    <dd class="leading-snug text-night-muted">{{ $option['label'] }}</dd>
                </div>
            @endforeach
        </dl>

        {{-- Hitungan "terjawab" dibaca dari radio yang tercentang, karena jawaban baru dikirim ke server saat submit. --}}
        <form wire:submit="submit"
            x-data="{ answered: 0, count() { this.answered = new Set([...this.$root.querySelectorAll('input[type=radio]:checked')].map((input) => input.name)).size } }"
            x-init="count()" @change="count()">
            @if ($showMatches)
                <section aria-labelledby="match-title" class="mt-6">
                    <h2 id="match-title" class="text-[17px] font-bold">Apakah kopi ini cocok dengan seleramu?</h2>
                    @foreach ($recommendations as $recommendation)
                        <x-choice-group wire:key="match-{{ $recommendation->id }}" :model="'matches.'.$recommendation->id"
                            :label="$recommendation->coffee->name" :options="['1' => 'Cocok', '0' => 'Tidak cocok']" :layout="2" :live="false" />
                    @endforeach
                </section>
            @endif

            <section @class(['mt-6' => $showMatches])>
                @foreach ($items as $item)
                    <x-choice-group wire:key="item-{{ $item->id }}" :model="'answers.'.$item->id" :label="$item->statement"
                        :eyebrow="str_pad($loop->iteration, 2, '0', STR_PAD_LEFT).($item->aspect ? ' · '.$item->aspect : '')"
                        :options="$scale" :layout="5" :live="false" />
                @endforeach
            </section>

            @if ($errors->any())
                <x-respondent-alert variant="danger" class="mt-6">Masih ada pertanyaan yang belum dijawab.</x-respondent-alert>
            @endif

            <x-respondent-actions>
                <x-slot:back>
                    <x-respondent-button variant="link" :href="route('respondent.result')">Kembali</x-respondent-button>
                </x-slot:back>
                <span class="text-sm text-night-muted"><span x-text="answered">0</span> dari {{ $total }} terjawab</span>
                <x-respondent-button type="submit" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Kirim jawaban</span>
                    <span wire:loading wire:target="submit">Mengirim...</span>
                </x-respondent-button>
            </x-respondent-actions>
        </form>
    </div>
</div>
