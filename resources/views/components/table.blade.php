{{-- Sel angka diberi class "text-right tabular-nums" oleh pemakai agar angka rata kanan dan sejajar. --}}
<div class="overflow-x-auto rounded-lg border border-line bg-surface print:overflow-visible">
    <table {{ $attributes->class([
        'w-full text-left text-sm print:text-xs [&_tr]:break-inside-avoid',
        'print:[&_th]:px-2 print:[&_td]:px-2 print:[&_th]:py-1 print:[&_td]:py-1',
        '[&_th]:px-4 [&_th]:py-2.5 [&_th]:font-semibold',
        '[&_td]:px-4 [&_td]:py-2.5 [&_td]:align-top',
    ]) }}>
        @isset($head)
            <thead class="border-b border-line bg-cream text-xs text-muted">
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody class="divide-y divide-line">
            {{ $slot }}
        </tbody>
    </table>
</div>
