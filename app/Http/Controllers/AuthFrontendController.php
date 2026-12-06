<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class AuthFrontendController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');

        try {
            $response = Http::acceptJson()->post($apiUrl.'/login', $credentials);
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

        $request->session()->regenerate();
        $request->session()->put([
            'api_token' => $token,
            'api_user' => $response->json('user'),
        ]);

        $redirectRoute = data_get($response->json('user'), 'role') === 'admin'
            ? 'kategori.index'
            : 'homePenjual';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
        $logoutError = null;

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->post($apiUrl.'/logout');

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
