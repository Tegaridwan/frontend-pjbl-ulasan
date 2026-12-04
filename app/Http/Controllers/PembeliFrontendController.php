<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PembeliFrontendController extends Controller
{
    private function apiUrl(string $path): string
    {
        $baseUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
        return $baseUrl . $path;
    }

    // 1. Halaman Beranda (dashboard.blade.php)
    public function index()
    {
        $penjualRes = Http::acceptJson()->get($this->apiUrl('/penjual'));
        $kategoriRes = Http::acceptJson()->get($this->apiUrl('/kategori'));

        $kategoris = $kategoriRes->successful()
            ? collect($kategoriRes->json('data', []))->map(fn ($item) => (object) $item)
            : collect();

        $penjualList = $penjualRes->successful()
            ? collect($penjualRes->json('data', []))->map(function ($item) use ($kategoris) {
                $p = json_decode(json_encode($item));
                $p->ulasan = collect($p->ulasan ?? [])->map(function ($u) {
                    $u->created_at = !empty($u->created_at) ? Carbon::parse($u->created_at) : null;
                    return $u;
                });

                // Pastikan objek kategori selalu tersedia meskipun API belum menyertakannya
                if (empty(data_get($p, 'kategori.Nama_Kategori')) && !empty($p->Id_Kategori)) {
                    $matched = $kategoris->first(fn ($k) => (string) ($k->Id_Kategori ?? $k->id ?? '') === (string) $p->Id_Kategori);
                    if ($matched) {
                        $p->kategori = $matched;
                    }
                }

                return $p;
            })
            : collect();

        return view('dashboard', compact('penjualList', 'kategoris'));
    }

    // 2. Halaman Detail Penjual (detail.blade.php)
    public function show($id)
    {
        $response = Http::acceptJson()->get($this->apiUrl('/penjual/' . $id));

        if ($response->failed() || !$response->json('data')) {
            abort(404, 'Penjual tidak ditemukan');
        }

        // Ubah array JSON menjadi Object agar cocok dengan $penjual->... di detail.blade.php
        $penjual = json_decode(json_encode($response->json('data')));

        // Pastikan kategori ikut terisi jika API belum menyertakannya
        if (empty(data_get($penjual, 'kategori.Nama_Kategori')) && !empty($penjual->Id_Kategori)) {
            $kategoriRes = Http::acceptJson()->get($this->apiUrl('/kategori'));
            if ($kategoriRes->successful()) {
                $matched = collect($kategoriRes->json('data', []))->first(function ($k) use ($penjual) {
                    $idKat = $k['Id_Kategori'] ?? $k['id'] ?? null;
                    return (string) $idKat === (string) $penjual->Id_Kategori;
                });
                if ($matched) {
                    $penjual->kategori = (object) $matched;
                }
            }
        }

        // Ubah array ulasan menjadi Collection & parse created_at menjadi Carbon agar diffForHumans() jalan
        $penjual->ulasan = collect($penjual->ulasan ?? [])->map(function ($u) {
            $u->created_at = !empty($u->created_at) ? Carbon::parse($u->created_at) : null;
            return $u;
        });

        return view('detail', compact('penjual'));
    }

    // 3. Proses Kirim Ulasan dari form-ulasan.blade.php
    public function storeUlasan(Request $request)
    {
        $request->validate([
            'Id_Penjual'   => 'required|integer',
            'Nama_Pembeli' => 'required|string|max:100',
            'Rating'       => 'required|integer|min:1|max:5',
            'Ulasan'       => 'required|string|max:250',
        ]);

        $response = Http::acceptJson()->post($this->apiUrl('/ulasan'), [
            'Id_Penjual'   => (int) $request->Id_Penjual,
            'Nama_Pembeli' => $request->Nama_Pembeli,
            'Rating'       => (int) $request->Rating,
            'Ulasan'       => $request->Ulasan,
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim.');
        }

        return back()
            ->withErrors($response->json('errors') ?? ['error' => 'Gagal mengirim ulasan.'])
            ->withInput();
    }
}