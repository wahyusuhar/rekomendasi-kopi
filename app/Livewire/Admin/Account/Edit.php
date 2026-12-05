<?php

namespace App\Livewire\Admin\Account;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Akun')]
class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $profile_current_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function saveProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profile_current_password' => ['required', 'current_password'],
        ], [], ['profile_current_password' => 'kata sandi saat ini']);

        $user->update(['name' => $validated['name'], 'email' => $validated['email']]);

        $this->reset('profile_current_password');
        $this->dispatch('notify', message: 'Nama dan email disimpan.');
    }

    public function savePassword(): void
    {
        $validated = $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        Auth::user()->update(['password' => Hash::make($validated['password'])]);
        session()->regenerate();

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('notify', message: 'Kata sandi diganti.');
    }

    public function render()
    {
        return view('livewire.admin.account.edit');
    }
}
