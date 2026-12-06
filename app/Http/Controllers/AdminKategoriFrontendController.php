<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminKategoriFrontendController extends Controller
{
    public function index(Request $request)
    {
        $response = $this->sendApiRequest($request, 'GET', '/kategori');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        $response->throw();

        $kategoriList = collect($response->json('data', []))
            ->map(fn (array $kategori) => (object) $kategori);

        return view('admin.kategori', compact('kategoriList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'Nama_Kategori' => ['required', 'string', 'max:255'],
        ]);

        $response = $this->sendApiRequest($request, 'POST', '/admin/kategori', $validated);
        if ($response instanceof RedirectResponse) {
            return $response;
        }
        if ($response->failed()) {
            return $this->handleMutationFailure($response, 'Gagal menambahkan kategori.');
        }

        return redirect()->route('kategori.index')
            ->with('success', $response->json('message', 'Kategori berhasil ditambahkan.'));
    }

    public function edit(Request $request, int $id)
    {
        $response = $this->sendApiRequest($request, 'GET', '/kategori');
        if ($response instanceof RedirectResponse) {
            return $response;
        }

        $response->throw();

        $kategori = collect($response->json('data', []))
            ->first(fn (array $item) => (string) ($item['Id_Kategori'] ?? '') === (string) $id);

        abort_if($kategori === null, 404, 'Kategori tidak ditemukan.');

        $kategori = (object) $kategori;

        return view('admin.editKategori', compact('kategori'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'Nama_Kategori' => ['required', 'string', 'max:255'],
        ]);

        $response = $this->sendApiRequest($request, 'PUT', '/admin/kategori/'.$id, $validated);
        if ($response instanceof RedirectResponse) {
            return $response;
        }
        if ($response->failed()) {
            return $this->handleMutationFailure($response, 'Gagal memperbarui kategori.');
        }

        return redirect()->route('kategori.index')
            ->with('success', $response->json('message', 'Kategori berhasil diperbarui.'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $response = $this->sendApiRequest($request, 'DELETE', '/admin/kategori/'.$id);
        if ($response instanceof RedirectResponse) {
            return $response;
        }
        if ($response->failed()) {
            return $this->handleMutationFailure($response, 'Gagal menghapus kategori.');
        }

        return redirect()->route('kategori.index')
            ->with('success', $response->json('message', 'Kategori berhasil dihapus.'));
    }

    private function sendApiRequest(
        Request $request,
        string $method,
        string $path,
        array $data = [],
    ): Response|RedirectResponse {
        $apiUrl = rtrim(env('API_BACKEND_URL', 'http://127.0.0.1:8000/api'), '/');
        $client = Http::withToken((string) $request->session()->get('api_token'))
            ->acceptJson();

        try {
            $response = match ($method) {
                'GET' => $client->get($apiUrl.$path),
                'POST' => $client->post($apiUrl.$path, $data),
                'PUT' => $client->put($apiUrl.$path, $data),
                'DELETE' => $client->delete($apiUrl.$path),
                default => throw new \InvalidArgumentException('Unsupported API request method.'),
            };
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'api' => 'Tidak dapat terhubung ke server backend. Coba lagi nanti.',
            ]);
        }

        if ($response->unauthorized()) {
            $request->session()->forget(['api_token', 'api_user']);

            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
        }

        return $response;
    }

    private function handleMutationFailure(Response $response, string $fallbackMessage): RedirectResponse
    {
        if ($response->forbidden()) {
            abort(403, $response->json('message', 'Akses khusus Admin.'));
        }

        if ($response->notFound()) {
            abort(404, $response->json('message', 'Kategori tidak ditemukan.'));
        }

        if ($response->status() === 422) {
            $errors = $response->json('errors');

            return back()->withInput()->withErrors(
                is_array($errors) ? $errors : ['api' => $response->json('message', $fallbackMessage)]
            );
        }

        $response->throw();
    }
}
