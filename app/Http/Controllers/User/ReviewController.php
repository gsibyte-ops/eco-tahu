<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Review;
use App\Support\MediaGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewController extends Controller
{
    public function store(Request $request, Pesanan $pesanan)
    {
        if ($pesanan->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if ($pesanan->order_status !== 'selesai') {
            return back()->with('error', 'Anda hanya bisa memberi ulasan untuk pesanan yang sudah selesai.');
        }

        $validated = $request->validate([
            'produk_id'       => 'nullable|integer|exists:produk,id',
            'reviewable_id'   => 'nullable|integer',
            'reviewable_type' => 'nullable|in:produk,tahu,limbah',
            'rating'          => 'required|integer|min:1|max:5',
            'komentar'        => 'nullable|string|max:500',
            'media'           => MediaGuard::photoOrVideoRules(false, 5120, 20480),
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer'  => 'Rating harus berupa angka.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
            'komentar.max'    => 'Komentar maksimal 500 karakter.',
        ]);

        $produkId = (int) ($validated['produk_id'] ?? $validated['reviewable_id'] ?? 0);
        $produk = Produk::findOrFail($produkId);

        $adaDiPesanan = $pesanan->detail()
            ->where('produk_id', $produk->id)
            ->exists();

        if (!$adaDiPesanan) {
            return back()->with('error', 'Anda hanya bisa memberi ulasan untuk produk yang Anda beli.');
        }

        $sudahReview = Review::where('user_id', Auth::id())
            ->where('pesanan_id', $pesanan->id)
            ->where('produk_id', $produk->id)
            ->exists();

        if ($sudahReview) {
            return back()->with('error', 'Anda sudah memberi ulasan untuk produk ini.');
        }

        $mediaPath = null;
        $mediaType = null;
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mediaType = MediaGuard::detectMediaType($file);
            $mediaPath = $file->store('reviews', 'public');
        }

        Review::create([
            'user_id'    => Auth::id(),
            'pesanan_id' => $pesanan->id,
            'produk_id'  => $produk->id,
            'rating'     => $validated['rating'],
            'komentar'   => $validated['komentar'] ?? null,
            'media_path' => $mediaPath,
            'media_type' => $mediaType,
        ]);

        return back()->with('success', 'Ulasan berhasil dikirim. Terima kasih!');
    }

    public function destroy(Review $review)
    {
        if ($review->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if ($review->media_path && Storage::disk('public')->exists($review->media_path)) {
            Storage::disk('public')->delete($review->media_path);
        }

        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
