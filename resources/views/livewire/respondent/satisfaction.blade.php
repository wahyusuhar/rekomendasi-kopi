<div>
    <x-progress :step="4" />

    <form wire:submit="submit">
        <x-respondent-card>
            <x-respondent-heading lead="Bagaimana" accent="pendapatmu?" subtitle="Pilih seberapa setuju kamu dengan tiap pernyataan." />

            <dl class="mt-5 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 rounded-lg border border-line bg-cream px-4 py-3 text-sm">
                @foreach ($scale as $option)
                    <dt class="font-semibold text-espresso">{{ $option['short'] }}</dt>
                    <dd class="text-muted">{{ $option['label'] }}</dd>
                @endforeach
            </dl>

            <div class="mt-8 space-y-8">
                @if ($precisionEnabled && $recommendations->isNotEmpty())
                    <section class="space-y-6">
                        <h2 class="text-base font-semibold text-espresso">Apakah kopi ini cocok dengan seleramu?</h2>
                        @foreach ($recommendations as $recommendation)
                            <fieldset wire:key="match-{{ $recommendation->id }}">
                                <legend class="mb-2.5 font-display text-lg font-semibold text-espresso">{{ $recommendation->coffee->name }}</legend>
                                <div class="grid grid-cols-2 gap-2.5">
                                    @foreach (['1' => 'Cocok', '0' => 'Tidak cocok'] as $value => $label)
                                        <label class="relative">
                                            <input type="radio" wire:model="matches.{{ $recommendation->id }}" value="{{ $value }}" class="peer sr-only">
                                            <span @class([
                                                'flex min-h-12 cursor-pointer items-center rounded-md border bg-surface px-4 text-left text-base text-espresso',
                                                'hover:border-coffee peer-checked:border-coffee peer-checked:bg-coffee/10 peer-checked:font-semibold',
                                                'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-coffee',
                                                'border-danger' => $errors->has("matches.{$recommendation->id}"),
                                                'border-line' => ! $errors->has("matches.{$recommendation->id}"),
                                            ])>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <x-input-error :for="'matches.'.$recommendation->id" />
                            </fieldset>
                        @endforeach
                    </section>
                @endif

                <section class="space-y-7">
                    @foreach ($items as $item)
                        <fieldset wire:key="item-{{ $item->id }}">
                            <legend class="mb-2.5 text-base font-semibold text-espresso">
                                <span class="text-muted">{{ $loop->iteration }}.</span> {{ $item->statement }}
                            </legend>
                            <div class="grid grid-cols-5 gap-2">
                                @foreach ($scale as $value => $option)
                                    <label class="relative">
                                        <input type="radio" wire:model="answers.{{ $item->id }}" value="{{ $value }}" class="peer sr-only">
                                        <span title="{{ $option['label'] }}" @class([
                                            'flex h-12 cursor-pointer items-center justify-center rounded-md border bg-surface text-sm text-espresso',
                                            'hover:border-coffee peer-checked:border-coffee peer-checked:bg-coffee/10 peer-checked:font-semibold peer-checked:text-coffee',
                                            'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-coffee',
                                            'border-danger' => $errors->has("answers.{$item->id}"),
                                            'border-line' => ! $errors->has("answers.{$item->id}"),
                                        ])>
                                            {{ $option['short'] }}
                                            <span class="sr-only">({{ $option['label'] }})</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :for="'answers.'.$item->id" />
                        </fieldset>
                    @endforeach
                </section>

                @if ($errors->any())
                    <x-alert variant="danger" :icon="false">Masih ada pertanyaan yang belum dijawab.</x-alert>
                @endif
            </div>

            <x-slot:footer>
                <x-button variant="secondary" size="lg" :href="route('respondent.result')" class="md:mr-auto">Kembali</x-button>
                <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="submit" class="flex-1 md:flex-none">
                    <span wire:loading.remove wire:target="submit">Kirim jawaban</span>
                    <span wire:loading wire:target="submit">Mengirim...</span>
                </x-button>
            </x-slot:footer>
        </x-respondent-card>
    </form>
</div>
