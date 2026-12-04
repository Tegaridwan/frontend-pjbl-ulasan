<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class PenjualApiFrontendController extends Controller
{
    public function dashboard(Request $request)
    {
        $response = $this->getProtectedApi($request, '/penjual-saya');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        if ($response->notFound()) {
            return view('homePenjual', ['penjual' => null]);
        }

        $response->throw();

        $penjual = $this->asObject($response->json('data'));
        if ($penjual) {
            $penjual->ulasan = $this->transformReviews($penjual->ulasan ?? []);
        }

        return view('homePenjual', compact('penjual'));
    }

    public function profil(Request $request)
    {
        $response = $this->getProtectedApi($request, '/penjual-saya');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        $penjual = $response->successful() ? $this->asObject($response->json('data')) : null;

        $kategoriRes = $this->getProtectedApi($request, '/kategori');
        $kategoris = ($kategoriRes instanceof Response && $kategoriRes->successful())
            ? collect($kategoriRes->json('data', []))->map(fn ($item) => (object) $item)
            : collect();

        return view('editPenjual', compact('penjual', 'kategoris'));
    }

    public function storeProfil(Request $request)
    {
        $validated = $request->validate([
            'Id_Kategori' => 'nullable',
            'Nama_Penjual' => 'required|string|max:255',
            'Alamat_Penjual' => 'required|string',
            'No_Telp_Penjual' => 'required|string|max:20',
            'Deskripsi' => 'nullable|string',
        ]);

        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->post($apiUrl.'/penjual', $validated);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.',
            ]);
        }

        if ($response->unauthorized()) {
            $request->session()->forget(['api_token', 'api_user']);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
        }

        if ($response->failed()) {
            return back()->withInput()->withErrors(
                $response->json('errors') ?? ['api' => $response->json('message', 'Gagal menyimpan profil toko.')]
            );
        }

        return redirect()
            ->route('homePenjual')
            ->with('success', 'Profil toko berhasil disimpan.');
    }

    public function reviews(Request $request)
    {
        $response = $this->getProtectedApi($request, '/penjual/ulasan');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        if ($response->notFound()) {
            return view('ViewUlasan', ['ulasanList' => collect()]);
        }

        $response->throw();

        $ulasanList = $this->transformReviews($response->json('data', []));

        return view('ViewUlasan', compact('ulasanList'));
    }

    private function getProtectedApi(Request $request, string $path): Response|RedirectResponse
    {
        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->get($apiUrl.$path);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withErrors([
                'api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.',
            ]);
        }

        if ($response->unauthorized()) {
            $request->session()->forget(['api_token', 'api_user']);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
        }

        return $response;
    }

    private function transformReviews(iterable $reviews): Collection
    {
        return collect($reviews)->map(function (array|object $review) {
            $review = (object) $review;
            if (is_array($review->respon ?? null)) {
                $review->respon = (object) $review->respon;
            }

            $review->created_at = ! empty($review->created_at)
                ? Carbon::parse($review->created_at)
                : null;

            return $review;
        });
    }

    private function asObject(?array $data): ?object
    {
        return $data === null ? null : json_decode(json_encode($data));
    }
}