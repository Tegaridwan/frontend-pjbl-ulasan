<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenjualReviewExportTest extends TestCase
{
    public function test_export_route_forwards_the_authenticated_xlsx_download(): void
    {
        Http::fake([
            '*' => Http::response('xlsx-content', 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan-ulasan-juni.xlsx"',
            ]),
        ]);

        $response = $this->withSession([
            'api_token' => 'seller-token',
            'api_user' => ['role' => 'user'],
        ])->get('/penjual/ulasan/export');

        $response->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="laporan-ulasan-juni.xlsx"')
            ->assertContent('xlsx-content');

        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'GET'
            && str_ends_with($request->url(), '/penjual/ulasan/export')
            && $request->hasHeader('Authorization', 'Bearer seller-token'));
    }
}
