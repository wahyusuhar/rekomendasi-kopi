<x-layouts::auth title="Masuk admin">
    <div class="mx-auto max-w-sm">
        <h1 class="font-display text-2xl font-semibold text-espresso">Masuk admin</h1>
        <p class="mt-2 text-sm text-muted">Khusus peneliti untuk mengelola data kopi dan melihat hasil kuesioner.</p>

        <x-card class="mt-6">
            <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
                @csrf

                <div>
                    <x-label for="email">Email</x-label>
                    <x-input name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
                    <x-input-error for="email" />
                </div>

                <div>
                    <x-label for="password">Kata sandi</x-label>
                    {{-- Tombol mata untuk menampilkan atau menyembunyikan kata sandi yang sedang diketik. --}}
                    <div x-data="{ show: false }" class="relative">
                        <x-input name="password" type="password" x-bind:type="show ? 'text' : 'password'" required
                            autocomplete="current-password" class="pr-11" />
                        <button type="button" @click="show = !show" x-bind:aria-pressed="show.toString()" aria-pressed="false"
                            x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi"
                            x-bind:title="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" title="Tampilkan kata sandi"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-muted hover:text-coffee">
                            <x-lucide-eye x-show="!show" class="size-4" aria-hidden="true" />
                            <x-lucide-eye-off x-show="show" x-cloak class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                    <x-input-error for="password" />
                </div>

                <label class="flex items-center gap-2 text-sm text-espresso">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded-md border-line accent-coffee">
                    Ingat saya
                </label>

                <x-button type="submit" class="w-full">Masuk</x-button>
            </form>
        </x-card>
    </div>
</x-layouts::auth>
