<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KategoriFrontendControllerTest extends TestCase
{
    public function test_kategori_index_renders_admin_kategori_view_with_categories(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/kategori' => Http::response([
                'data' => [
                    [
                        'Id_Kategori' => 1,
                        'Nama_Kategori' => 'Kuliner',
                        'Deskripsi_Kategori' => 'Makanan dan minuman',
                        'jumlah_produk' => 10,
                    ],
                ],
            ]),
        ]);

        $this->withSession([
            'api_token' => 'admin-token',
            'api_user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
        ])
            ->get(route('kategori.index'))
            ->assertOk()
            ->assertViewIs('admin.kategori')
            ->assertSee('Kelola Kategori Toko')
            ->assertSee('Kuliner')
            ->assertSee('Makanan dan minuman');
    }

    public function test_store_kategori_posts_to_backend_and_redirects_to_index(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/kategori' => Http::response([
                'message' => 'Kategori ditambahkan',
            ], 201),
        ]);

        $this->withSession([
            'api_token' => 'admin-token',
            'api_user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
        ])
            ->post(route('kategori.store'), [
                'Nama_Kategori' => 'Elektronik',
                'Deskripsi_Kategori' => 'Gadget dan aksesoris',
                'jumlah_produk' => 5,
            ])
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('success', 'Kategori berhasil ditambahkan.');

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'http://127.0.0.1:8000/api/kategori'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer admin-token')
                && $request['Nama_Kategori'] === 'Elektronik';
        });
    }

    public function test_edit_kategori_renders_edit_view(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/kategori/3' => Http::response([
                'data' => [
                    'Id_Kategori' => 3,
                    'Nama_Kategori' => 'Fashion',
                    'Deskripsi_Kategori' => 'Pakaian',
                    'jumlah_produk' => 12,
                ],
            ]),
        ]);

        $this->withSession([
            'api_token' => 'admin-token',
            'api_user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
        ])
            ->get(route('kategori.edit', 3))
            ->assertOk()
            ->assertViewIs('admin.editKategori')
            ->assertSee('Edit Kategori Toko')
            ->assertSee('Fashion');
    }

    public function test_update_and_destroy_kategori_send_requests_to_backend(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/kategori/3' => Http::response([
                'message' => 'Berhasil',
            ]),
        ]);

        $session = [
            'api_token' => 'admin-token',
            'api_user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
        ];

        $this->withSession($session)
            ->put(route('kategori.update', 3), [
                'Nama_Kategori' => 'Fashion Pria',
                'Deskripsi_Kategori' => 'Pakaian pria',
                'jumlah_produk' => 8,
            ])
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('success', 'Kategori berhasil diperbarui.');

        $this->withSession($session)
            ->delete(route('kategori.destroy', 3))
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('success', 'Kategori berhasil dihapus.');

        Http::assertSentCount(2);
    }
}
