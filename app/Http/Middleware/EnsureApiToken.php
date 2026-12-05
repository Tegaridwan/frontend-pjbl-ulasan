<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get('api_token');

        if (! is_string($token) || $token === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Silakan login untuk membuka halaman penjual.']);
        }

        return $next($request);
    }
}
