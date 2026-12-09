<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_404_page_renders_for_unknown_public_route(): void
    {
        $this->get('/halaman-yang-tidak-ada-di-dieng')
            ->assertNotFound()
            ->assertSee('Error 404')
            ->assertSee('Halaman yang Anda cari tidak tersedia')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Lihat Katalog Villa');
    }

    public function test_custom_403_page_renders_when_admin_hits_owner_only_route(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertForbidden()
            ->assertSee('Error 403')
            ->assertSee('Akses Dibatasi')
            ->assertSee('Kembali ke Dashboard Admin');
    }

    public function test_all_custom_error_blade_views_compile_cleanly_without_database_dependency(): void
    {
        $expected = [
            '401' => 'Autentikasi Diperlukan',
            '403' => 'Akses Dibatasi',
            '404' => 'Halaman Tidak Ditemukan',
            '419' => 'Sesi Halaman Berakhir',
            '429' => 'Terlalu Banyak Permintaan',
            '500' => 'Gangguan Server',
            '503' => 'Pemeliharaan Sistem',
        ];

        foreach ($expected as $code => $label) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString("Error {$code}", $html);
            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString('Villa Dieng Pilihan', $html);
        }
    }
}
