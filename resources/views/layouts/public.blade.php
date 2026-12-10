{{-- Layout halaman responden: tema gelap, font sistem, navbar kaca melayang. footer=false menyembunyikan judul penelitian di bawah. --}}
@props(['title' => null, 'footer' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="night" class="bg-night">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen overflow-x-clip bg-night font-system text-night-text">
    <x-respondent-nav />

    <main>
        {{ $slot }}
    </main>

    @if ($footer)
        <footer class="mx-auto max-w-280 px-4 pb-10 sm:px-6">
            <p class="border-t border-night-line pt-6 text-sm leading-relaxed text-night-muted">{{ App\Models\Setting::researchTitle() }}</p>
        </footer>
    @endif

    @livewireScripts
</body>
</html>
