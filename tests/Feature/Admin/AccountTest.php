<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Account\Edit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Lama',
            'email' => 'lama@contoh.test',
            'password' => Hash::make('sandi-lama-123'),
        ]);
        $this->actingAs($this->admin);
    }

    public function test_account_page_renders_and_is_in_menu(): void
    {
        $this->get(route('admin.account.edit'))
            ->assertOk()
            ->assertSee('Ganti kata sandi')
            ->assertSee('href="'.route('admin.account.edit').'"', false);
    }

    public function test_profile_change_requires_current_password(): void
    {
        Livewire::test(Edit::class)
            ->set('name', 'Admin Baru')
            ->set('email', 'baru@contoh.test')
            ->set('profile_current_password', 'salah')
            ->call('saveProfile')
            ->assertHasErrors(['profile_current_password' => 'current_password']);

        $this->assertSame('lama@contoh.test', $this->admin->fresh()->email);

        Livewire::test(Edit::class)
            ->set('name', 'Admin Baru')
            ->set('email', 'baru@contoh.test')
            ->set('profile_current_password', 'sandi-lama-123')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertSame('Admin Baru', $this->admin->fresh()->name);
        $this->assertSame('baru@contoh.test', $this->admin->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'lain@contoh.test']);

        Livewire::test(Edit::class)
            ->set('email', 'lain@contoh.test')
            ->set('profile_current_password', 'sandi-lama-123')
            ->call('saveProfile')
            ->assertHasErrors(['email' => 'unique']);
    }

    public function test_password_change_validates_old_password_and_confirmation(): void
    {
        Livewire::test(Edit::class)
            ->set('current_password', 'salah')
            ->set('password', 'sandi-baru-456')
            ->set('password_confirmation', 'sandi-baru-456')
            ->call('savePassword')
            ->assertHasErrors(['current_password' => 'current_password']);

        Livewire::test(Edit::class)
            ->set('current_password', 'sandi-lama-123')
            ->set('password', 'sandi-baru-456')
            ->set('password_confirmation', 'beda')
            ->call('savePassword')
            ->assertHasErrors(['password' => 'confirmed']);

        Livewire::test(Edit::class)
            ->set('current_password', 'sandi-lama-123')
            ->set('password', 'pendek')
            ->set('password_confirmation', 'pendek')
            ->call('savePassword')
            ->assertHasErrors('password')
            ->assertSee('Kolom kata sandi baru minimal terdiri dari 8 karakter.');

        $this->assertTrue(Hash::check('sandi-lama-123', $this->admin->fresh()->password));
    }

    public function test_password_change_lets_admin_log_in_with_new_password(): void
    {
        Livewire::test(Edit::class)
            ->set('current_password', 'sandi-lama-123')
            ->set('password', 'sandi-baru-456')
            ->set('password_confirmation', 'sandi-baru-456')
            ->call('savePassword')
            ->assertHasNoErrors()
            ->assertSet('current_password', '')
            ->assertSet('password', '');

        auth()->logout();

        $this->post(route('admin.login'), ['email' => 'lama@contoh.test', 'password' => 'sandi-lama-123'])->assertSessionHasErrors('email');
        $this->post(route('admin.login'), ['email' => 'lama@contoh.test', 'password' => 'sandi-baru-456'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_artisan_command_resets_password_of_the_only_admin(): void
    {
        $this->artisan('admin:password')
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'sandi-cadangan-789')
            ->expectsQuestion('Ulangi kata sandi baru', 'sandi-cadangan-789')
            ->expectsOutput('Kata sandi untuk lama@contoh.test sudah diganti.')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('sandi-cadangan-789', $this->admin->fresh()->password));
    }

    public function test_artisan_command_rejects_unknown_email_and_mismatch(): void
    {
        $this->artisan('admin:password', ['email' => 'tidak-ada@contoh.test'])
            ->expectsOutput('Akun dengan email tidak-ada@contoh.test tidak ditemukan.')
            ->assertFailed();

        $this->artisan('admin:password', ['email' => 'lama@contoh.test'])
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'sandi-cadangan-789')
            ->expectsQuestion('Ulangi kata sandi baru', 'lain-lagi-000')
            ->expectsOutput('Konfirmasi kata sandi tidak cocok.')
            ->assertFailed();

        $this->assertTrue(Hash::check('sandi-lama-123', $this->admin->fresh()->password));
    }
}
