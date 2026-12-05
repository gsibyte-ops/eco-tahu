<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;

class ProdukController extends Controller
{
    public function index()
    {
        $jenis = strtolower(trim((string) request('jenis', '')));
        if (!in_array($jenis, ['tahu', 'limbah'], true)) {
            $jenis = '';
        }

        $query = Produk::with('kategori')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->aktif();

        if ($jenis !== '') {
            $query->where('jenis', $jenis);
        }

        if (request('kategori')) {
            $query->where('kategori_id', request('kategori'));
        }

        if (request('q')) {
            $query->where('nama_produk', 'like', '%' . request('q') . '%');
        }

        if (request('sort') === 'termurah') {
            $query->orderBy('harga');
        } elseif (request('sort') === 'termahal') {
            $query->orderByDesc('harga');
        } else {
            $query->orderByDesc('id');
        }

        $produk = $query->paginate(12)->withQueryString();

        $kategoriQuery = Kategori::orderBy('nama_kategori');
        if ($jenis === 'tahu') {
            $kategoriQuery->where('tipe', 'produk_tahu');
        } elseif ($jenis === 'limbah') {
            $kategoriQuery->where('tipe', 'limbah');
        }
        $kategori = $kategoriQuery->get();

        $counts = [
            'all'    => Produk::aktif()->count(),
            'tahu'   => Produk::aktif()->tahu()->count(),
            'limbah' => Produk::aktif()->limbah()->count(),
        ];

        return view('user.produk.index', compact('produk', 'kategori', 'jenis', 'counts'));
    }

    public function show($slug)
    {
        $produk = Produk::with('kategori')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->where('slug', $slug)
            ->aktif()
            ->firstOrFail();

        $related = Produk::withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->aktif()
            ->where('id', '!=', $produk->id)
            ->where('jenis', $produk->jenis)
            ->limit(4)
            ->get();

        return view('user.produk.show', compact('produk', 'related'));
    }
}
