<div class="max-w-2xl space-y-6">
    <x-card title="Nama dan email">
        <form wire:submit="saveProfile" class="space-y-4">
            <div>
                <x-label for="name">Nama</x-label>
                <x-input wire:model="name" autocomplete="name" required />
                <x-input-error for="name" />
            </div>
            <div>
                <x-label for="email">Email</x-label>
                <x-input wire:model="email" type="email" autocomplete="username" required />
                <p class="mt-1.5 text-xs text-muted">Dipakai untuk masuk ke halaman admin.</p>
                <x-input-error for="email" />
            </div>
            <div>
                <x-label for="profile_current_password">Kata sandi saat ini</x-label>
                <x-input wire:model="profile_current_password" type="password" autocomplete="current-password" required />
                <x-input-error for="profile_current_password" />
            </div>
            <div class="flex justify-end border-t border-line pt-4">
                <x-button type="submit">Simpan nama dan email</x-button>
            </div>
        </form>
    </x-card>

    <x-card title="Ganti kata sandi">
        <form wire:submit="savePassword" class="space-y-4">
            <div>
                <x-label for="current_password">Kata sandi saat ini</x-label>
                <x-input wire:model="current_password" type="password" autocomplete="current-password" required />
                <x-input-error for="current_password" />
            </div>
            <div>
                <x-label for="password">Kata sandi baru</x-label>
                <x-input wire:model="password" type="password" autocomplete="new-password" required />
                <p class="mt-1.5 text-xs text-muted">Minimal 8 karakter.</p>
                <x-input-error for="password" />
            </div>
            <div>
                <x-label for="password_confirmation">Ulangi kata sandi baru</x-label>
                <x-input wire:model="password_confirmation" type="password" autocomplete="new-password" required />
            </div>
            <div class="flex justify-end border-t border-line pt-4">
                <x-button type="submit">Ganti kata sandi</x-button>
            </div>
        </form>
    </x-card>

    <p class="text-sm text-muted">
        Lupa kata sandi? Jalankan <code class="rounded-md bg-surface px-1.5 py-0.5 text-espresso">php artisan admin:password</code>
        di terminal laptop ini.
    </p>
</div>
