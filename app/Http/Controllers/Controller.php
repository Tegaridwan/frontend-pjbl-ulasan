<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

abstract class Controller
{
    protected function apiUrl(string $path = ''): string
    {
        $baseUrl = rtrim((string) config('services.backend.api_url'), '/');

        if ($path === '') {
            return $baseUrl;
        }

        return $baseUrl.'/'.ltrim($path, '/');
    }

    protected function backendClient(?string $token = null): PendingRequest
    {
        $client = Http::acceptJson()
            ->connectTimeout(15)
            ->timeout(60);

        if (is_string($token) && $token !== '') {
            $client = $client->withToken($token);
        }

        return $client;
    }
}
