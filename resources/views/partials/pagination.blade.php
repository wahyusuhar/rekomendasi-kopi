@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3 text-sm print:hidden">
        <p class="text-muted tabular-nums">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <div class="flex items-center gap-2">
            <x-button variant="secondary" size="sm" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" :disabled="$paginator->onFirstPage()">
                <x-lucide-chevron-left class="size-4" aria-hidden="true" />
                Sebelumnya
            </x-button>
            <span class="px-1 text-muted tabular-nums">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
            <x-button variant="secondary" size="sm" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" :disabled="! $paginator->hasMorePages()">
                Berikutnya
                <x-lucide-chevron-right class="size-4" aria-hidden="true" />
            </x-button>
        </div>
    </nav>
@endif
