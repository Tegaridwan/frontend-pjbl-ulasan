<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use InvalidArgumentException;

class AdminKategoriFrontendController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        try {
            $response = $this->backendClient((string) $request->session()->get('api_token'))
                ->get($this->apiUrl('/kategori'));
        } catch (ConnectionException $exception) {
            report($exception);

            $errors = (new ViewErrorBag)->put(
                'default',
                new MessageBag(['api' => 'Tidak dapat terhubung ke server backend. Coba lagi nanti.'])
            );

            return view('admin.kategori', [
                'kategoriList' => collect(),
                'errors' => $errors,
            ]);
        }

        if ($response->unauthorized()) {
            $request->session()->forget(['api_token', 'api_user']);

            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi login berakhir. Silakan login kembali.']);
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

    public function edit(Request $request, int $id): View|RedirectResponse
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendApiRequest(
        Request $request,
        string $method,
        string $path,
        array $data = [],
    ): Response|RedirectResponse {
        $client = $this->backendClient((string) $request->session()->get('api_token'));
        $url = $this->apiUrl($path);

        try {
            $response = match ($method) {
                'GET' => $client->get($url),
                'POST' => $client->post($url, $data),
                'PUT' => $client->put($url, $data),
                'DELETE' => $client->delete($url),
                default => throw new InvalidArgumentException('Unsupported API request method.'),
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

        return back()->withInput()->withErrors(['api' => $fallbackMessage]);
    }
}
