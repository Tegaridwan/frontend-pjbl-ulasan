<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class KategoriFrontendController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $apiUrl = $this->apiUrl();

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->get($apiUrl.'/kategori');
        } catch (ConnectionException $exception) {
            report($exception);

            $errors = (new ViewErrorBag)->put(
                'default',
                new MessageBag(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.'])
            );

            return view('admin.kategori', [
                'kategoriList' => collect(),
                'errors' => $errors,
            ]);
        }

        if ($response->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        $items = $response->json('data');
        if (! is_array($items)) {
            $raw = $response->json();
            $items = is_array($raw) && array_is_list($raw) ? $raw : [];
        }

        $kategoriList = collect($items)->map(fn (array $item): object => $this->normalizeKategori($item));

        return view('admin.kategori', compact('kategoriList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'Nama_Kategori' => ['required', 'string', 'max:255'],
            'Deskripsi_Kategori' => ['nullable', 'string'],
            'jumlah_produk' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->post($this->apiUrl().'/kategori', $validated);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
        }

        if ($response->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        if ($response->failed()) {
            return back()
                ->withInput()
                ->withErrors($response->json('errors') ?? ['api' => $response->json('message', 'Gagal menambahkan kategori.')]);
        }

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Request $request, string $id): View|RedirectResponse
    {
        $apiUrl = $this->apiUrl();
        $token = $request->session()->get('api_token');

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->get($apiUrl.'/kategori/'.$id);
        } catch (ConnectionException $exception) {
            report($exception);

            return redirect()
                ->route('kategori.index')
                ->withErrors(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
        }

        if ($response->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        if ($response->successful()) {
            $data = $response->json('data') ?? $response->json();
            if (is_array($data) && ! array_is_list($data)) {
                $kategori = $this->normalizeKategori($data);

                return view('admin.editKategori', compact('kategori'));
            }
        }

        try {
            $listResponse = Http::withToken($token)
                ->acceptJson()
                ->get($apiUrl.'/kategori');
        } catch (ConnectionException $exception) {
            report($exception);

            return redirect()
                ->route('kategori.index')
                ->withErrors(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
        }

        if ($listResponse->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        $matched = collect($listResponse->json('data', []))->first(function (array $item) use ($id): bool {
            $itemId = $item['Id_Kategori'] ?? $item['id'] ?? null;

            return (string) $itemId === $id;
        });

        if (! is_array($matched)) {
            abort(404, 'Kategori tidak ditemukan.');
        }

        $kategori = $this->normalizeKategori($matched);

        return view('admin.editKategori', compact('kategori'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'Nama_Kategori' => ['required', 'string', 'max:255'],
            'Deskripsi_Kategori' => ['nullable', 'string'],
            'jumlah_produk' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->put($this->apiUrl().'/kategori/'.$id, $validated);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
        }

        if ($response->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        if ($response->failed()) {
            return back()
                ->withInput()
                ->withErrors($response->json('errors') ?? ['api' => $response->json('message', 'Gagal memperbarui kategori.')]);
        }

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        try {
            $response = Http::withToken($request->session()->get('api_token'))
                ->acceptJson()
                ->delete($this->apiUrl().'/kategori/'.$id);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withErrors(['api' => 'Tidak dapat terhubung ke server. Coba lagi nanti.']);
        }

        if ($response->unauthorized()) {
            return $this->redirectExpiredSession($request);
        }

        if ($response->failed()) {
            return back()
                ->withErrors($response->json('errors') ?? ['api' => $response->json('message', 'Gagal menghapus kategori.')]);
        }

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function apiUrl(): string
    {
        return rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function normalizeKategori(array $item): object
    {
        $kategori = (object) $item;
        $kategori->Id_Kategori = $kategori->Id_Kategori ?? $kategori->id ?? null;
        $kategori->Nama_Kategori = $kategori->Nama_Kategori ?? $kategori->nama_kategori ?? '';
        $kategori->Deskripsi_Kategori = $kategori->Deskripsi_Kategori ?? $kategori->deskripsi_kategori ?? null;
        $kategori->jumlah_produk = $kategori->jumlah_produk ?? 0;

        return $kategori;
    }

    private function redirectExpiredSession(Request $request): RedirectResponse
    {
        $request->session()->forget(['api_token', 'api_user']);

        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
    }
}
