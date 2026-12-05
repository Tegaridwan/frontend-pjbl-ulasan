<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class HomeController extends Controller
{
    public function index()
    {
        $url = rtrim(config('services.backend.url'), '/');

        $response = Http::acceptJson()
            ->get($url . '/api/penjual');

        // Tampilkan error jika backend gagal merespons.
        $response->throw();

        $penjualList = $response->object()->data;

        return view('dashboard', compact('penjualList'));
    }

    public function show(string $id)
    {
        $url = rtrim(config('services.backend.url'), '/');

        $response = Http::acceptJson()
            ->get($url . '/api/penjual/' . $id);

        if ($response->notFound()) {
            abort(404);
        }

        $response->throw();

        $penjual = $response->object()->data;

        return view('detail', compact('penjual'));
    }
}