<?php

namespace App\Http\Controllers;

use App\Models\Edukasi;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\Review;

class HomeController extends Controller
{
    public function index()
    {
        $produkPilihan = Produk::with('kategori')
            ->aktif()
            ->tahu()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $limbahPilihan = Produk::with('kategori')
            ->aktif()
            ->limbah()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $kategori = Kategori::withCount(['produk', 'produkTahu', 'limbah'])
            ->orderBy('id')
            ->limit(4)
            ->get();

        $edukasi = Edukasi::withCount('likes')
            ->visibleToUser()
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $resepTerbaru = Resep::withCount('likes')
            ->visibleToUser()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $stats = [
            'total_pesanan_selesai' => Pesanan::where('order_status', 'selesai')->count(),
            'total_review'          => Review::count(),
            'rating_rata'           => round((float) (Review::avg('rating') ?? 0), 1),
            'total_produk'          => Produk::aktif()->count(),
        ];

        $recentReviews = Review::with(['user', 'produk'])
            ->where('rating', '>=', 4)
            ->whereNotNull('komentar')
            ->where('komentar', '!=', '')
            ->orderByDesc('created_at')
            ->limit(24)
            ->get();

        $distinctUsers = $recentReviews->unique('user_id')->values();
        $testimoniReal = $distinctUsers->count() >= 3
            ? $distinctUsers->take(8)
            : $recentReviews->take(8);

        return view('user.home', compact(
            'produkPilihan',
            'limbahPilihan',
            'kategori',
            'edukasi',
            'resepTerbaru',
            'stats',
            'testimoniReal'
        ));
    }
}
