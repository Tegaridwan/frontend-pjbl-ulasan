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

    public function test_admin_login_redirects_to_kategori_index(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/login' => Http::response([
                'message' => 'Login berhasil',
                'user' => [
                    'id' => 1,
                    'name' => 'Admin Utama',
                    'email' => 'admin@example.com',
                    'role' => 'admin',
                ],
                'access_token' => 'admin-access-token',
                'token_type' => 'Bearer',
            ]),
            'http://127.0.0.1:8000/api/kategori' => Http::response([
                'data' => [],
            ]),
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('api_token', 'admin-access-token')
            ->assertSessionHas('api_user.role', 'admin');

        $this->get(route('kategori.index'))
            ->assertOk()
            ->assertViewIs('admin.kategori')
            ->assertSee('Kelola Kategori Toko');
    }

    public function test_register_page_displays_the_register_form(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Register Penjual');
    }

    public function test_successful_registration_redirects_to_login_with_success_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/register' => Http::response([
                'message' => 'Registrasi berhasil',
                'user' => [
                    'id' => 15,
                    'name' => 'Toko Baru',
                    'email' => 'tokobaru@example.com',
                ],
            ], 201),
        ]);

        $this->post('/register', [
            'name' => 'Toko Baru',
            'email' => 'tokobaru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect('/login')
            ->assertSessionHas('success', 'Registrasi berhasil. Silakan login.');

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'http://127.0.0.1:8000/api/register'
                && $request['name'] === 'Toko Baru'
                && $request['email'] === 'tokobaru@example.com'
                && $request['password'] === 'password123'
                && $request['password_confirmation'] === 'password123';
        });

        $this->get('/login')
            ->assertOk()
            ->assertSee('Registrasi berhasil. Silakan login.');
    }

    public function test_registration_with_unconfirmed_password_fails_validation(): void
    {
        Http::preventStrayRequests();
        Http::fake();

        $this->from('/register')
            ->post('/register', [
                'name' => 'Toko Baru',
                'email' => 'tokobaru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'berbeda123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['password']);

        Http::assertNothingSent();
    }

    public function test_registration_validation_errors_from_backend_are_returned_to_register_form(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/register' => Http::response([
                'message' => 'Email sudah terdaftar.',
                'errors' => [
                    'email' => ['Email sudah digunakan.'],
                ],
            ], 422),
        ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Toko Baru',
                'email' => 'existing@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Email sudah digunakan.'])
            ->assertSessionHasInput('name', 'Toko Baru')
            ->assertSessionHasInput('email', 'existing@example.com')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_registration_connection_failure_returns_error_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://127.0.0.1:8000/api/register' => Http::failedConnection(),
        ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Toko Baru',
                'email' => 'tokobaru@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
    }
}
