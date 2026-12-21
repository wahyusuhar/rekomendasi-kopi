{{-- Halaman masuk admin dengan tampilan yang sama seperti halaman responden (tema gelap, navbar kaca, tanpa ikon). --}}
@php
    $inputClass = 'block min-h-12 w-full rounded-[12px] border bg-night-track px-4 text-base text-night-text placeholder:text-night-muted/70 focus:border-night-caramel focus:outline-2 focus:outline-offset-2 focus:outline-night-text';
@endphp

<x-layouts::public title="Masuk admin">
    <section class="mx-auto mt-6 max-w-280 px-4 pb-18 sm:px-6">
        <div class="grid overflow-hidden rounded-[20px] border border-night-line bg-night-surface md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="relative hidden min-h-120 md:block">
                <img src="{{ asset('images/responden/beranda.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
                <div aria-hidden="true" class="night-shade-bottom absolute inset-0"></div>
            </div>

            <div class="px-5 py-9 sm:px-10 md:py-12">
                <p class="text-sm text-night-muted">Khusus peneliti</p>
                <h1 class="mt-2 text-[28px] leading-[1.15] font-extrabold tracking-[-0.02em] sm:text-4xl">Masuk admin</h1>
                <p class="mt-2.5 text-base leading-[1.55] text-night-photo">Kelola data kopi dan lihat hasil kuesioner responden.</p>

                <form method="POST" action="{{ route('admin.login') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-[15px] font-semibold">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                            @class([$inputClass, 'mt-2', 'border-night-danger' => $errors->has('email'), 'border-night-line' => ! $errors->has('email')])>
                        <x-respondent-error for="email" />
                    </div>

                    <div>
                        <label for="password" class="block text-[15px] font-semibold">Kata sandi</label>
                        {{-- Tombol teks untuk menampilkan atau menyembunyikan kata sandi yang sedang diketik. --}}
                        <div x-data="{ show: false }" class="relative mt-2">
                            <input id="password" name="password" type="password" x-bind:type="show ? 'text' : 'password'" required
                                autocomplete="current-password"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                @class([$inputClass, 'pr-28', 'border-night-danger' => $errors->has('password'), 'border-night-line' => ! $errors->has('password')])>
                            <button type="button" @click="show = !show" x-bind:aria-pressed="show.toString()" aria-pressed="false"
                                x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-1 right-1 rounded-[9px] px-3.5 text-sm font-bold text-night-muted hover:bg-night-line hover:text-night-text focus-visible:outline-2 focus-visible:outline-offset-2">
                                <span x-text="show ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
                            </button>
                        </div>
                        <x-respondent-error for="password" />
                    </div>

                    <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] text-night-photo">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                            class="size-5 shrink-0 cursor-pointer appearance-none rounded-[5px] border-[1.5px] border-night-muted/60 bg-night-track checked:border-2 checked:border-night-caramel checked:bg-night-caramel checked:shadow-[inset_0_0_0_3px_var(--color-night-track)] focus-visible:outline-2 focus-visible:outline-offset-2">
                        Ingat saya
                    </label>

                    <x-respondent-button type="submit" class="w-full">Masuk</x-respondent-button>
                </form>

                <x-respondent-button variant="link" :href="route('home')" class="mt-4">Kembali ke beranda</x-respondent-button>
            </div>
        </div>
    </section>
</x-layouts::public>
