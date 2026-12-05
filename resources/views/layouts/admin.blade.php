@props(['title' => null])

@php
    $menu = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
        ['label' => 'Penilai', 'route' => 'admin.raters.index', 'active' => 'admin.raters.*', 'icon' => 'user-check'],
        ['label' => 'Kopi', 'route' => 'admin.coffees.index', 'active' => 'admin.coffees.*', 'icon' => 'coffee'],
        ['label' => 'Segmen & Bobot', 'route' => 'admin.segments.index', 'active' => 'admin.segments.*', 'icon' => 'layers'],
        ['label' => 'Kuesioner', 'route' => 'admin.questionnaire.index', 'active' => 'admin.questionnaire.*', 'icon' => 'clipboard-list'],
        ['label' => 'Responden', 'route' => 'admin.respondents.index', 'active' => 'admin.respondents.*', 'icon' => 'users'],
        ['label' => 'Rekap Kepuasan', 'route' => 'admin.satisfaction.index', 'active' => 'admin.satisfaction.*', 'icon' => 'chart-column'],
        ['label' => 'Pengaturan', 'route' => 'admin.settings.edit', 'active' => 'admin.settings.*', 'icon' => 'settings'],
        ['label' => 'Akun', 'route' => 'admin.account.edit', 'active' => 'admin.account.*', 'icon' => 'user-cog'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
    {{-- Dipasang sebelum halaman tergambar agar sidebar yang ditutup tidak sempat berkedip muncul. --}}
    <script>
        if (localStorage.getItem('admin-sidebar') === 'collapsed') document.documentElement.dataset.sidebar = 'collapsed';
    </script>
</head>
<body class="min-h-screen">
    <div x-data="{
            sidebarOpen: false,
            collapsed: document.documentElement.dataset.sidebar === 'collapsed',
            desktop: window.matchMedia('(min-width: 64rem)').matches,
            init() {
                window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => this.desktop = event.matches);
            },
            toggleSidebar() {
                if (! this.desktop) {
                    this.sidebarOpen = ! this.sidebarOpen;
                    return;
                }
                this.collapsed = ! this.collapsed;
                document.documentElement.dataset.sidebar = this.collapsed ? 'collapsed' : 'open';
                localStorage.setItem('admin-sidebar', document.documentElement.dataset.sidebar);
            },
        }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen lg:flex">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-espresso/40 lg:hidden" aria-hidden="true"></div>

        <aside id="admin-sidebar"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-200 lg:sticky lg:top-0 lg:h-svh lg:translate-x-0 lg:in-data-[sidebar=collapsed]:w-16 print:hidden">
            {{-- Saat ditutup di desktop, sidebar menyempit jadi deretan ikon; teks tetap ada untuk pembaca layar. --}}
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-4 lg:in-data-[sidebar=collapsed]:justify-center lg:in-data-[sidebar=collapsed]:px-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 font-semibold text-espresso"
                    :title="desktop && collapsed ? @js(config('app.name')) : null">
                    <x-coffee-cup class="size-10" />
                    <span class="lg:in-data-[sidebar=collapsed]:sr-only">{{ config('app.name') }}</span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="rounded-md p-1 text-muted hover:text-espresso lg:hidden">
                    <x-lucide-x class="size-5" aria-hidden="true" />
                    <span class="sr-only">Tutup menu</span>
                </button>
            </div>

            <nav aria-label="Menu admin" class="flex-1 overflow-y-auto p-3 lg:in-data-[sidebar=collapsed]:p-2">
                <ul class="space-y-0.5">
                    @foreach ($menu as $item)
                        @php $active = request()->routeIs($item['active']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                :title="desktop && collapsed ? @js($item['label']) : null"
                                @class([
                                    'flex items-center gap-3 rounded-md px-3 py-2 text-sm lg:in-data-[sidebar=collapsed]:justify-center lg:in-data-[sidebar=collapsed]:px-0 lg:in-data-[sidebar=collapsed]:py-2.5',
                                    'bg-coffee/10 font-semibold text-coffee' => $active,
                                    'text-espresso hover:bg-cream' => ! $active,
                                ])>
                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4 shrink-0" aria-hidden="true" />
                                <span class="lg:in-data-[sidebar=collapsed]:sr-only">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-line bg-surface px-4 sm:px-6 print:hidden">
                <button type="button" @click="toggleSidebar()" aria-controls="admin-sidebar"
                    :aria-expanded="(desktop ? ! collapsed : sidebarOpen).toString()"
                    :title="(desktop ? ! collapsed : sidebarOpen) ? 'Tutup menu' : 'Buka menu'"
                    class="rounded-md p-1 text-muted hover:text-espresso">
                    <x-lucide-panel-left class="size-5" aria-hidden="true" />
                    <span class="sr-only">Buka atau tutup menu</span>
                </button>

                <div class="ml-auto flex items-center gap-3">
                    <a href="{{ route('admin.account.edit') }}" class="hidden text-sm text-muted hover:text-coffee sm:inline">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">
                            <x-lucide-log-out class="size-4" aria-hidden="true" />
                            Keluar
                        </x-button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 print:p-0">
                <p class="mb-2 hidden text-xs text-muted print:block">
                    {{ App\Models\Setting::researchTitle() }} · dicetak {{ now()->translatedFormat('j F Y H:i') }}
                </p>

                @if ($title)
                    <h1 class="mb-6 font-display text-2xl font-semibold text-espresso print:mb-4">{{ $title }}</h1>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <div x-data="{
            show: false,
            message: '',
            timer: null,
            notify(message) {
                this.message = message;
                this.show = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.show = false, 3000);
            },
        }"
        @if (session('status')) x-init="notify(@js(session('status')))" @endif
        @notify.window="notify($event.detail.message)"
        aria-live="polite"
        class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex justify-center px-4 print:hidden">
        <div x-show="show" x-cloak x-transition.opacity.duration.150ms class="pointer-events-auto w-full max-w-sm rounded-lg bg-surface">
            <x-alert variant="success">
                <span x-text="message"></span>
            </x-alert>
        </div>
    </div>

    @livewireScripts
</body>
</html>
