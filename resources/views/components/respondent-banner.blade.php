{{-- Banner langkah kuesioner: foto latar statis, gradien gelap dari kiri, judul, dan garis kemajuan karamel. --}}
@props(['step', 'total' => 4, 'title', 'subtitle' => null, 'image'])

<section {{ $attributes->class('mx-auto mt-6 max-w-280 px-4 sm:px-6') }}>
    <div class="relative flex min-h-55 flex-col justify-center overflow-hidden rounded-[20px] px-5 pt-8 pb-12 sm:px-10">
        <img src="{{ asset('images/responden/'.$image) }}" alt="" class="absolute inset-0 size-full object-cover">
        <div aria-hidden="true" class="night-shade-left absolute inset-0"></div>

        <div class="relative max-w-140">
            <p class="text-sm text-night-muted">Langkah {{ $step }} dari {{ $total }}</p>
            <h1 class="mt-2 text-[28px] leading-[1.15] font-extrabold tracking-[-0.02em] sm:text-4xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2.5 text-base leading-[1.55] text-night-photo">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="absolute inset-x-5 bottom-5 h-1 rounded-[2px] bg-night-text/12 sm:inset-x-10" role="progressbar"
            aria-label="Langkah {{ $step }} dari {{ $total }}" aria-valuemin="1" aria-valuemax="{{ $total }}" aria-valuenow="{{ $step }}">
            <div class="h-1 rounded-[2px] bg-night-caramel" style="width: {{ $step / $total * 100 }}%"></div>
        </div>
    </div>
</section>
