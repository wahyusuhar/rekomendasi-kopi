<x-layouts::public title="Masuk admin">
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
                    <x-input name="password" type="password" required autocomplete="current-password" />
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
</x-layouts::public>
