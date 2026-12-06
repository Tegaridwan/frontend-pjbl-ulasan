<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminKategoriFrontendController extends Controller
{
    public function index(Request $request){
        // Pastikan halaman admin hanya bisa dibuka akun admin.
        if (data_get($request->session()->get('api_user'), 'role') !== 'admin') {
            abort(403, 'Akses khusus Admin.');
        }

        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');

        try {
            // Endpoint daftar kategori backend bersifat publik.
            $response = Http::acceptJson()->get($apiUrl . '/kategori');
        } catch (ConnectionException $exception) {
            report($exception);
            abort(502, 'Tidak dapat terhubung ke server backend.');
        }
        
        $response->throw();

        $kategoriList = collect($response->json('data', []))
            ->map(fn (array $kategori) => (object) $kategori);

        return view('admin.kategori', compact('kategoriList'));
    }
}
