@props(['title', 'close' => 'closeModal'])

<div class="fixed inset-0 z-50 flex items-end justify-center bg-espresso/40 sm:items-center sm:p-4"
    x-data x-trap.noscroll="true" @keydown.escape.window="$wire.call('{{ $close }}')">
    <div role="dialog" aria-modal="true" aria-labelledby="modal-title"
        {{ $attributes->class('max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-lg border border-line bg-surface sm:rounded-lg') }}>
        <header class="flex items-center justify-between gap-4 border-b border-line px-5 py-3">
            <h2 id="modal-title" class="text-base font-semibold text-espresso">{{ $title }}</h2>
            <button type="button" wire:click="{{ $close }}" class="rounded-md p-1 text-muted hover:text-espresso">
                <x-lucide-x class="size-5" aria-hidden="true" />
                <span class="sr-only">Tutup</span>
            </button>
        </header>

        <div class="px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="flex flex-col-reverse gap-2 border-t border-line px-5 py-3 sm:flex-row sm:justify-end">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
