<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenjualApiFrontendControllerTest extends TestCase
{
    public function test_seller_dashboard_requires_an_api_token(): void
    {
        $this->get('/homePenjual')
            ->assertRedirect('/login');
    }

    public function test_seller_dashboard_loads_profile_and_reviews_with_the_session_token(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Data toko penjual berhasil dimuat',
                'data' => [
                    'Id_Penjual' => 12,
                    'Nama_Penjual' => 'Toko Contoh',
                    'Alamat_Penjual' => 'Bandung',
                    'No_Telp_Penjual' => '08123456789',
                    'Deskripsi' => 'Deskripsi toko',
                    'ulasan' => [
                        [
                            'Nama_Pembeli' => 'Pembeli',
                            'Rating' => 5,
                            'Ulasan' => 'Bagus',
                            'created_at' => '2026-12-01T10:00:00.000000Z',
                            'respon' => null,
                        ],
                    ],
                ],
            ]),
        ]);

        $this->withSession([
            'api_token' => 'seller-api-token',
            'api_user' => ['name' => 'Penjual Contoh'],
        ])->get('/homePenjual')
            ->assertOk()
            ->assertViewIs('homePenjual')
            ->assertSee('Toko Contoh')
            ->assertSee('Pembeli');

        Http::assertSent(function (ClientRequest $request): bool {
            return str_ends_with($request->url(), '/api/penjual-saya')
                && $request->hasHeader('Authorization', 'Bearer seller-api-token');
        });
    }

    public function test_dashboard_handles_an_account_without_a_store_profile(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Profil toko belum dibuat',
                'data' => null,
            ], 404),
        ]);

        $this->withSession(['api_token' => 'seller-api-token'])
            ->get('/homePenjual')
            ->assertOk()
            ->assertSee('Profil toko belum tersedia');
    }

    public function test_reviews_page_loads_the_authenticated_sellers_reviews(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Data ulasan penjual berhasil dimuat',
                'data' => [
                    [
                        'Nama_Pembeli' => 'Pembeli Contoh',
                        'Rating' => 4,
                        'Ulasan' => 'Pelayanan ramah',
                        'created_at' => '2026-12-01T10:00:00.000000Z',
                        'respon' => ['Respon' => 'Terima kasih'],
                    ],
                ],
            ]),
        ]);

        $this->withSession(['api_token' => 'seller-api-token'])
            ->get('/penjual/ulasan')
            ->assertOk()
            ->assertViewIs('ViewUlasan')
            ->assertSee('Pembeli Contoh')
            ->assertSee('Pelayanan ramah')
            ->assertSee('Terima kasih');

        Http::assertSent(function (ClientRequest $request): bool {
            return str_ends_with($request->url(), '/api/penjual/ulasan')
                && $request->hasHeader('Authorization', 'Bearer seller-api-token');
        });
    }

    public function test_expired_api_token_is_cleared_and_redirected_to_login(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->withSession(['api_token' => 'expired-token'])
            ->get('/homePenjual')
            ->assertRedirect('/login')
            ->assertSessionMissing('api_token');
    }
}
