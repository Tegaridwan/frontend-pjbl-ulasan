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

            if (empty(data_get($penjual, 'kategori.Nama_Kategori')) && !empty($penjual->Id_Kategori)) {
                $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
                $kategoriRes = Http::acceptJson()->get($apiUrl.'/kategori');

                if ($kategoriRes->successful()) {
                    $matched = collect($kategoriRes->json('data', []))->first(function ($item) use ($penjual) {
                        $id = $item['Id_Kategori'] ?? $item['id'] ?? null;
                        return (string) $id === (string) $penjual->Id_Kategori;
                    });

                    if ($matched) {
                        $penjual->kategori = (object) $matched;
                    }
                }
            }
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

        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
        $kategoriRes = Http::acceptJson()->get($apiUrl.'/kategori');
        $kategoris = $kategoriRes->successful()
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
                ->post($apiUrl.'/simpan-penjual', $validated);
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

        if ($response->successful() && !empty($response->json('data'))) {
            $ulasanList = $this->transformReviews($response->json('data', []));
            return view('ViewUlasan', compact('ulasanList'));
        }

        $penjualRes = $this->getProtectedApi($request, '/penjual-saya');
        if ($penjualRes instanceof RedirectResponse) {
            return $penjualRes;
        }

        if ($penjualRes->successful()) {
            $penjual = $this->asObject($penjualRes->json('data'));
            $ulasanList = $this->transformReviews($penjual->ulasan ?? []);
            return view('ViewUlasan', compact('ulasanList'));
        }

        return view('ViewUlasan', ['ulasanList' => collect()]);
    }

    public function exportReviews(Request $request)
    {
        $response = $this->getProtectedApi($request, '/penjual/ulasan/export');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        $response->throw();

        return response($response->body(), $response->status(), [
            'Content-Type' => $response->header('Content-Type', 'application/octet-stream'),
            'Content-Disposition' => $response->header(
                'Content-Disposition',
                'attachment; filename="laporan-ulasan.xlsx"'
            ),
        ]);
    }

    public function storeRespon(Request $request)
    {
        $validated = $request->validate([
            'Id_Ulasan' => 'required|integer',
            'Respon' => 'required|string|max:255',
        ]);

        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
        $token = $request->session()->get('api_token');

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->post($apiUrl.'/respon', [
                    'Id_Respon' => (int) $validated['Id_Ulasan'],
                    'Respon'    => $validated['Respon'],
                ]);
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

        if ($response->failed()) {
            return back()->withInput()->withErrors(
                $response->json('errors') ?? ['api' => $response->json('message', 'Gagal mengirim balasan ulasan.')]
            );
        }

        return back()->with('success', 'Balasan berhasil dikirim.');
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