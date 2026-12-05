<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Produk;

class LimbahController extends Controller
{
    public function index()
    {
        $params = array_merge(['jenis' => 'limbah'], request()->only(['kategori', 'q', 'sort']));
        return redirect()->route('user.produk.index', $params);
    }

    public function show($slug)
    {
        $produk = Produk::where('slug', $slug)->aktif()->firstOrFail();
        return redirect()->route('user.produk.show', $produk->slug);
    }
}
