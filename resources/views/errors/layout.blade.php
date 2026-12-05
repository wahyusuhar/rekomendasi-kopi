{{-- Tidak memakai layout publik agar halaman error tetap tampil saat database bermasalah. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-10">
    <main class="w-full max-w-md rounded-lg border border-line bg-surface px-6 py-8 text-center">
        <p class="text-sm font-semibold tabular-nums text-muted">@yield('code')</p>
        <h1 class="mt-1 font-display text-2xl font-semibold text-espresso">@yield('title')</h1>
        <p class="mt-3 text-base text-espresso">@yield('message')</p>
        <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
            @yield('actions')
            <x-button variant="secondary" :href="url('/')">Ke beranda</x-button>
        </div>
    </main>
</body>
</html>
