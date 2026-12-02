<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthFrontendControllerTest extends TestCase
{
    public function test_login_page_displays_the_login_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Login Penjual');
    }

    public function test_successful_login_stores_the_api_token_in_the_session(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Login berhasil',
                'user' => ['id' => 12, 'email' => 'seller@example.com'],
                'access_token' => 'test-access-token',
                'token_type' => 'Bearer',
            ]),
        ]);

        $this->post('/login', [
            'email' => 'seller@example.com',
            'password' => 'password123',
        ])
            ->assertRedirect('/homePenjual')
            ->assertSessionHas('api_token', 'test-access-token')
            ->assertSessionHas('api_user.id', 12);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'http://127.0.0.1:8000/api/login'
                && $request['email'] === 'seller@example.com'
                && $request['password'] === 'password123';
        });

        $this->get('/')
            ->assertOk()
            ->assertSee('Login berhasil.');
    }

    public function test_invalid_credentials_are_returned_to_the_login_form(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Email atau password salah.',
                'data' => null,
            ], 401),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'seller@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.'])
            ->assertSessionMissing('api_token');
    }
}
