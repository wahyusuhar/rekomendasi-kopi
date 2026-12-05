@props(['title' => null])

<section {{ $attributes->class('rounded-lg border border-line bg-surface') }}>
    @if ($title)
        <header class="border-b border-line px-5 py-3">
            <h2 class="text-base font-semibold text-espresso">{{ $title }}</h2>
        </header>
    @endif
    <div class="px-5 py-4">
        {{ $slot }}
    </div>
</section>
