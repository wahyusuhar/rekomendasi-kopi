<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_is_in_indonesian(): void
    {
        $this->get('/tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke beranda');
    }

    public function test_unknown_respondent_in_admin_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.respondents.show', 999))
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_server_error_hides_technical_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/uji-error', fn () => throw new RuntimeException('rahasia-teknis SQLSTATE'));

        $this->get('/uji-error')
            ->assertStatus(500)
            ->assertSee('Terjadi kesalahan')
            ->assertSee('Beri tahu petugas, lalu coba lagi')
            ->assertDontSee('kedai')
            ->assertDontSee('rahasia-teknis')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('RuntimeException');
    }

    public function test_too_many_requests_page_is_in_indonesian(): void
    {
        Route::get('/uji-429', fn () => abort(429));

        $this->get('/uji-429')->assertStatus(429)->assertSee('Terlalu banyak percobaan');
    }
}
