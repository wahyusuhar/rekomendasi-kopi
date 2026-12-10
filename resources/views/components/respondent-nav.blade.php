{{--
    Navbar kaca halaman responden: melayang di atas konten (sticky), menu aktif berupa pil karamel.
    Di bawah lebar lg menu tengah disembunyikan dan diganti tombol "Menu" agar tidak menumpuk.
    Hasil dan Kepuasan baru bisa dibuka setelah kuesioner selesai (sudah ada responden di sesi ini); sebelum itu
    tampil redup tanpa tautan. Setelahnya semua menu bisa dipakai untuk kembali ke halaman sebelumnya.
--}}
@php
    $hasResult = App\Support\RespondentSession::respondent() !== null;
    $links = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Kuesioner', 'href' => route('respondent.profile'), 'active' => request()->routeIs('respondent.profile', 'respondent.taste')],
        ['label' => 'Hasil', 'href' => route('respondent.result'), 'active' => request()->routeIs('respondent.result'), 'locked' => ! $hasResult],
        ['label' => 'Kepuasan', 'href' => route('respondent.satisfaction'), 'active' => request()->routeIs('respondent.satisfaction'), 'locked' => ! $hasResult],
    ];
@endphp

<header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-30 px-4 pt-4 sm:px-6 print:hidden">
    <nav aria-label="Menu utama" @click.outside="open = false"
        class="night-glass relative mx-auto flex h-16 max-w-280 items-center justify-between gap-4 rounded-full pr-2.5 pl-5 sm:pl-6.5">
        <a href="{{ route('home') }}" class="text-[17px] font-extrabold tracking-[-0.01em] whitespace-nowrap text-night-text">
            Garasi Ngopi<span class="text-night-caramel">.</span>
        </a>

        <div class="night-glass-track hidden gap-0.5 rounded-full p-1 lg:flex">
            @foreach ($links as $link)
                @if ($link['locked'] ?? false)
                    <span aria-disabled="true" title="Selesaikan kuesioner dulu untuk membuka menu ini"
                        class="cursor-not-allowed rounded-full px-4.5 py-2.25 text-[13px] font-bold tracking-[0.05em] text-night-muted/40 uppercase">{{ $link['label'] }}</span>
                    @continue
                @endif
                <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif @class([
                    'rounded-full px-4.5 py-2.25 text-[13px] font-bold tracking-[0.05em] uppercase',
                    'night-pill-active bg-night-caramel text-night-on-caramel' => $link['active'],
                    'text-night-muted hover:text-night-text' => ! $link['active'],
                ])>{{ $link['label'] }}</a>
            @endforeach
        </div>

        <a href="{{ route('respondent.resume') }}"
            class="night-cta hidden rounded-full bg-night-caramel px-5.5 py-3 text-sm font-bold whitespace-nowrap text-night-on-caramel hover:bg-night-caramel/90 lg:inline-flex">
            Buka hasil dengan kode
        </a>

        <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-controls="respondent-menu"
            class="night-glass-track min-h-11 rounded-full px-5 text-sm font-bold tracking-[0.05em] text-night-text uppercase lg:hidden">
            Menu
        </button>

        <div id="respondent-menu" x-show="open" x-cloak x-transition.opacity
            class="absolute inset-x-0 top-[calc(100%+8px)] rounded-[24px] border border-night-line bg-night-surface p-2 shadow-[0_12px_32px_rgba(0,0,0,0.4)] lg:hidden">
            @foreach ($links as $link)
                @if ($link['locked'] ?? false)
                    <span aria-disabled="true"
                        class="flex min-h-12 cursor-not-allowed items-center justify-between gap-3 rounded-[16px] px-4 text-sm font-bold tracking-[0.05em] text-night-muted/40 uppercase">
                        {{ $link['label'] }}
                        <span class="text-xs font-medium tracking-normal normal-case">Selesaikan kuesioner dulu</span>
                    </span>
                    @continue
                @endif
                <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif @class([
                    'flex min-h-12 items-center rounded-[16px] px-4 text-sm font-bold tracking-[0.05em] uppercase',
                    'bg-night-caramel text-night-on-caramel' => $link['active'],
                    'text-night-muted hover:bg-night-track hover:text-night-text' => ! $link['active'],
                ])>{{ $link['label'] }}</a>
            @endforeach
            <a href="{{ route('respondent.resume') }}"
                class="mt-2 flex min-h-12 items-center justify-center rounded-[16px] bg-night-caramel px-4 text-sm font-bold text-night-on-caramel">
                Buka hasil dengan kode
            </a>
        </div>
    </nav>
</header>
