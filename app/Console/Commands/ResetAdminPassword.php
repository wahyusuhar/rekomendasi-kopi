<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password {email? : Email akun admin; boleh dikosongkan jika hanya ada satu akun}';

    protected $description = 'Atur ulang kata sandi akun admin (cadangan jika lupa kata sandi)';

    public function handle(): int
    {
        $user = $this->resolveUser();

        if (! $user) {
            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi baru (minimal 8 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi baru');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'string', Password::min(8), 'confirmed']],
            [],
            ['password' => 'kata sandi'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user->update(['password' => Hash::make($password)]);
        $this->info("Kata sandi untuk {$user->email} sudah diganti.");

        return self::SUCCESS;
    }

    private function resolveUser(): ?User
    {
        $email = $this->argument('email');

        if ($email) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                $this->error("Akun dengan email {$email} tidak ditemukan.");
            }

            return $user;
        }

        $users = User::orderBy('id')->get();

        if ($users->count() === 1) {
            return $users->first();
        }

        if ($users->isEmpty()) {
            $this->error('Belum ada akun admin. Jalankan php artisan db:seed untuk membuat akun bawaan.');

            return null;
        }

        $email = $this->choice('Pilih akun admin', $users->pluck('email')->all());

        return $users->firstWhere('email', $email);
    }
}
