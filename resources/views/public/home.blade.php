@php
    $coffees = App\Models\Coffee::orderBy('name')->get();
    $previous = App\Support\RespondentSession::respondent();
@endphp

<x-layouts::public :footer="false">
    {{-- Foto ditarik ke atas sejauh tinggi navbar (16px + 64px) agar navbar kaca menimpa bagian atasnya. --}}
    <section class="mx-auto -mt-20 max-w-280 px-4 sm:px-6">
        <div class="relative h-155 overflow-hidden rounded-b-[24px]">
            <img src="{{ asset('images/responden/beranda.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
            <div aria-hidden="true" class="night-shade-hero absolute inset-0"></div>

            <div class="absolute inset-x-5 bottom-8 flex flex-wrap items-end justify-between gap-8 sm:inset-x-12 sm:bottom-12 sm:gap-10">
                <div class="max-w-155">
                    <p class="text-sm text-night-photo">{{ App\Models\Setting::researchTitle() }}</p>
                    <h1 class="mt-2.5 text-[36px] leading-[1.08] font-extrabold tracking-[-0.025em] sm:text-[52px]">Cari kopi yang pas dengan lidahmu</h1>
                    <p class="mt-4 text-base leading-[1.6] text-night-photo sm:text-[17px]">
                        Isi kebiasaan minum kopi dan selera rasamu. Sistem mencocokkannya dengan penilaian barista,
                        lalu menampilkan kopi yang paling cocok untukmu.
                    </p>
                </div>
                <div class="flex w-full flex-col items-start gap-2.5 sm:w-auto">
                    <x-respondent-button :href="route('respondent.profile')" class="w-full sm:w-auto">Mulai kuesioner</x-respondent-button>
                    <span class="text-[13px] text-night-photo">Cukup isi inisial, tanpa nama lengkap.</span>
                </div>
            </div>
        </div>
    </section>

    @if ($previous)
        <div class="mx-auto mt-6 max-w-280 px-4 sm:px-6">
            <x-respondent-alert variant="warning" class="flex flex-wrap items-center justify-between gap-4">
                <span>Di perangkat ini masih tersimpan hasil dengan kode <strong class="text-night-text">{{ $previous->code }}</strong>.
                    Kalau kamu responden berikutnya, mulai sebagai responden baru.</span>
                <span class="flex w-full flex-wrap items-center gap-x-5 gap-y-3 sm:w-auto">
                    <a href="{{ route('respondent.result') }}" class="font-semibold text-night-caramel underline underline-offset-4">Lihat hasil itu</a>
                    <x-respondent-restart />
                </span>
            </x-respondent-alert>
        </div>
    @endif

    @if ($coffees->isNotEmpty())
        <section class="mx-auto max-w-280 px-4 pt-14 pb-18 sm:px-6" aria-labelledby="coffee-list-title">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h2 id="coffee-list-title" class="text-[22px] font-bold">Kopi yang bisa direkomendasikan</h2>
                <span class="text-sm text-night-muted">{{ $coffees->count() }} kopi · profil rasa dinilai barista</span>
            </div>

            <ul tabindex="0" aria-label="Daftar kopi, geser ke samping" class="mt-5 flex snap-x gap-5 overflow-x-auto pb-2">
                @foreach ($coffees as $coffee)
                    <li class="w-50 flex-none snap-start">
                        <x-coffee-photo :coffee="$coffee" tone="night" class="size-50 rounded-[14px] text-4xl" />
                        <p class="mt-3 text-base font-semibold">{{ $coffee->name }}</p>
                        <p class="mt-0.5 text-[13px] leading-[1.45] text-night-muted">
                            {{ $coffee->bean_origin }}<br>{{ $coffee->brew_method }}
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts::public>
