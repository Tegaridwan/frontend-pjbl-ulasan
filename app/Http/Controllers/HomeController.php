<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $response = $this->backendClient()
            ->get($this->apiUrl('/penjual'));

        $response->throw();

        $penjualList = $response->object()->data;

        return view('dashboard', compact('penjualList'));
    }

    public function show(string $id): View
    {
        $response = $this->backendClient()
            ->get($this->apiUrl('/penjual/'.$id));

        if ($response->notFound()) {
            abort(404);
        }

        $response->throw();

        $penjual = $response->object()->data;

        return view('detail', compact('penjual'));
    }
}
