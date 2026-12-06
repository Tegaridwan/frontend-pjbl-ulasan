<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FrontendDeploymentReadinessTest extends TestCase
{
    public function test_dashboard_uses_configured_backend_api_url(): void
    {
        config(['services.backend.api_url' => 'https://api.example.test/api']);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.example.test/api/penjual' => Http::response(['data' => []]),
            'https://api.example.test/api/kategori' => Http::response(['data' => []]),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Belum ada data penjual terdaftar.');
    }

    public function test_penjual_profil_uses_configured_backend_api_url(): void
    {
        config(['services.backend.api_url' => 'https://api.example.test/api']);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.example.test/api/penjual-saya' => Http::response([
                'data' => [
                    'Id_Penjual' => 5,
                    'Id_Kategori' => 2,
                    'Nama_Penjual' => 'Toko Online',
                    'Alamat_Penjual' => 'Jl. Merdeka',
                    'No_Telp_Penjual' => '08123456789',
                    'Deskripsi' => 'Toko terpercaya',
                ],
            ]),
            'https://api.example.test/api/kategori' => Http::response([
                'data' => [
                    ['Id_Kategori' => 2, 'Nama_Kategori' => 'Kuliner'],
                ],
            ]),
        ]);

        $this->withSession([
            'api_token' => 'seller-token',
            'api_user' => ['id' => 5, 'name' => 'Seller', 'role' => 'penjual'],
        ])
            ->get(route('penjual.edit'))
            ->assertOk()
            ->assertViewIs('editPenjual')
            ->assertSee('Toko Online')
            ->assertSee('Kuliner');

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.example.test/api/kategori');
    }

    public function test_export_reviews_redirects_with_error_when_backend_returns_500(): void
    {
        config(['services.backend.api_url' => 'https://api.example.test/api']);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.example.test/api/penjual/ulasan/export' => Http::response([
                'message' => 'Gagal membuat file laporan.',
            ], 500),
        ]);

        $this->withSession([
            'api_token' => 'seller-token',
            'api_user' => ['id' => 5, 'name' => 'Seller', 'role' => 'penjual'],
        ])
            ->get(route('penjual.ulasan.export'))
            ->assertRedirect(route('penjual.ulasan'))
            ->assertSessionHasErrors(['api' => 'Gagal membuat file laporan.']);
    }

    public function test_admin_kategori_edit_renders_cleanly_without_conflict_markers(): void
    {
        config(['services.backend.api_url' => 'https://api.example.test/api']);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.example.test/api/kategori' => Http::response([
                'data' => [
                    ['Id_Kategori' => 7, 'Nama_Kategori' => 'Elektronik'],
                ],
            ]),
        ]);

        $this->withSession([
            'api_token' => 'admin-token',
            'api_user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
        ])
            ->get(route('kategori.edit', 7))
            ->assertOk()
            ->assertViewIs('admin.editKategori')
            ->assertSee('Edit Kategori Toko')
            ->assertSee('Elektronik')
            ->assertDontSee('<<<<<<<')
            ->assertDontSee('>>>>>>>');
    }

    public function test_trusted_proxy_generates_https_form_actions(): void
    {
        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'fe-ulasan.onrender.com',
        ])
            ->get('/login')
            ->assertOk()
            ->assertSee('https://fe-ulasan.onrender.com/login', false);
    }
}
