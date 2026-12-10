{{-- Layout halaman masuk admin (tampilan terang dengan hiasan gelombang); halaman responden memakai layouts::public. --}}
@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen overflow-x-clip">
    {{-- Hiasan gelombang polos di pojok kiri atas dan kanan bawah, warna dari token tanpa gradien. --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 print:hidden">
        <svg viewBox="0 0 320 240" preserveAspectRatio="none" class="absolute top-0 left-0 h-32 w-44 sm:h-44 sm:w-64 lg:h-56 lg:w-80">
            <path d="M0 0h320c-38 26-70 30-104 44-40 17-50 58-92 76C82 138 40 150 0 196z" class="fill-line" />
            <path d="M0 0h200c-28 20-52 24-78 36-30 14-40 44-72 58C32 102 16 108 0 120z" class="fill-coffee/10" />
        </svg>
        <svg viewBox="0 0 320 240" preserveAspectRatio="none" class="absolute right-0 bottom-0 h-32 w-44 rotate-180 sm:h-44 sm:w-64 lg:h-56 lg:w-80">
            <path d="M0 0h320c-38 26-70 30-104 44-40 17-50 58-92 76C82 138 40 150 0 196z" class="fill-line" />
            <path d="M0 0h200c-28 20-52 24-78 36-30 14-40 44-72 58C32 102 16 108 0 120z" class="fill-coffee/10" />
        </svg>
    </div>

    <div class="relative">
        <header class="px-4 pt-5 pb-2 text-center">
            <a href="{{ route('home') }}" class="mx-auto block max-w-xl text-xs leading-snug text-muted hover:text-coffee sm:text-sm">
                {{ App\Models\Setting::researchTitle() }}
            </a>
        </header>

        <main class="mx-auto w-full max-w-5xl px-4 pt-4 pb-10 sm:pt-6 md:px-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
