<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use UnexpectedValueException;

class AuthFrontendController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        try {
            $response = $this->backendClient()->post($this->apiUrl('/register'), $validated);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withErrors(['email' => 'Tidak dapat terhubung ke server. Coba lagi nanti.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if ($response->status() === 422) {
            return back()
                ->withErrors($response->json('errors') ?? ['email' => $response->json('message', 'Data registrasi tidak valid.')])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if ($response->clientError()) {
            return back()
                ->withErrors(['email' => $response->json('message', 'Registrasi gagal. Silakan coba lagi.')])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $response->throw();

        return redirect()
            ->route('login')
            ->with('success', 'Registrasi berhasil. Silakan login.');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $response = $this->backendClient()->post($this->apiUrl('/login'), $credentials);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withErrors(['email' => 'Tidak dapat terhubung ke server. Coba lagi nanti.'])
                ->withInput($request->except('password'));
        }

        if ($response->status() === 401) {
            return back()
                ->withErrors(['email' => $response->json('message', 'Email atau password salah.')])
                ->withInput($request->except('password'));
        }

        if ($response->status() === 422) {
            return back()
                ->withErrors($response->json('errors') ?? ['email' => 'Data login tidak valid.'])
                ->withInput($request->except('password'));
        }

        $response->throw();

        $token = $response->json('access_token');
        if (! is_string($token) || $token === '') {
            throw new UnexpectedValueException('Backend login response is missing an access token.');
        }

        $user = $response->json('user');

        $request->session()->regenerate();
        $request->session()->put([
            'api_token' => $token,
            'api_user' => $user,
        ]);

        $role = data_get($user, 'role')
            ?? data_get($user, 'Role')
            ?? $response->json('role');

        $redirectRoute = is_string($role) && strtolower($role) === 'admin'
            ? 'kategori.index'
            : 'homePenjual';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Login berhasil.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $logoutError = null;

        try {
            $response = $this->backendClient($request->session()->get('api_token'))
                ->post($this->apiUrl('/logout'));

            if (! $response->successful() && ! $response->unauthorized()) {
                $response->throw();
            }
        } catch (ConnectionException $exception) {
            report($exception);
            $logoutError = 'Sesi lokal telah diakhiri, tetapi server tidak dapat mengonfirmasi logout.';
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($logoutError) {
            return redirect()->route('login')->withErrors(['email' => $logoutError]);
        }

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }
}
