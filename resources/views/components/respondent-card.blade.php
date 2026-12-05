{{--
    Kartu halaman responden. Bawaan: ilustrasi di kolom kiri (md ke atas) dan di atas judul (HP).
    compact: ilustrasi kecil di atas, satu kolom, untuk halaman berisi banyak (hasil).
--}}
@props(['compact' => false])

<div {{ $attributes->class(['rounded-lg border border-line bg-surface shadow-card', 'mx-auto max-w-3xl' => $compact]) }}>
    <div @class(['md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]' => ! $compact])>
        {{--
            HP: cangkir menempel di atas layar selama kartu di-scroll.
            Desktop: kolom ilustrasi tidak ikut menentukan tinggi kartu; cangkir menempel di tengah layar saat kolom kanan di-scroll.
        --}}
        <div @class([
            'sticky top-0 z-20 flex justify-center rounded-t-lg border-b border-coffee/30 bg-surface px-4 pt-4 pb-3',
            'md:relative md:z-auto md:min-h-72 md:rounded-none md:border-b-0 md:border-r md:p-0 lg:min-h-80' => ! $compact,
            'md:static md:border-b-0 md:pt-6 md:pb-0' => $compact,
        ])>
            <div @class(['md:absolute md:inset-0 md:px-6' => ! $compact])>
                <div @class(['md:sticky md:top-18 md:flex md:h-[calc(100svh-9rem)] md:max-h-full md:items-center md:justify-center' => ! $compact])>
                    <x-coffee-cup @class([
                        'size-24' => $compact,
                        'size-28 sm:size-32 md:size-36 lg:size-52' => ! $compact,
                    ]) />
                </div>
            </div>
        </div>

        <div @class(['min-w-0 px-4 pt-4 pb-6 sm:px-6', 'md:px-8 md:py-10' => ! $compact, 'md:px-8 md:pb-8' => $compact])>
            {{ $slot }}
        </div>
    </div>

    @isset($footer)
        <div class="sticky bottom-0 z-10 flex flex-wrap gap-3 rounded-b-lg border-t border-line bg-cream px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-6 md:static md:justify-end md:px-8 md:py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
