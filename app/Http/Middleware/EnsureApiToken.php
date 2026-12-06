<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiToken
{
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $token = $request->session()->get('api_token');

        if (! is_string($token) || $token === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Silakan login untuk melanjutkan.']);
        }

        if ($requiredRole !== null && data_get($request->session()->get('api_user'), 'role') !== $requiredRole) {
            abort(403, 'Akses khusus Admin.');
        }

        return $next($request);
    }
}
