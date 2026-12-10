<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_login_page_renders_in_indonesian(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Masuk admin')
            ->assertSee('Kata sandi')
            ->assertSee('Tampilkan kata sandi')
            ->assertSee('x-bind:type="show ? \'text\' : \'password\'"', false);
    }

    public function test_admin_can_log_in(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'rahasia-123'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_indonesian_message(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-123']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_empty_form_shows_indonesian_validation(): void
    {
        $this->post('/admin/login', [])
            ->assertSessionHasErrors([
                'email' => 'Kolom email wajib diisi.',
                'password' => 'Kolom kata sandi wajib diisi.',
            ]);
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $response = $this->post('/admin/login', ['email' => $user->email, 'password' => 'rahasia-123']);

        $response->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/logout')
            ->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_logged_in_admin_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/login')
            ->assertRedirect('/admin');
    }

    public function test_registration_and_password_reset_do_not_exist(): void
    {
        foreach (['/register', '/admin/register', '/forgot-password', '/admin/forgot-password', '/reset-password'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }
}
