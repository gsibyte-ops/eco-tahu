<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Review;
use App\Notifications\UpdatePesanan;
use App\Support\MediaGuard;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'produk_id' => 'nullable|integer',
            'item_id'   => 'nullable|integer',
            'item_type' => 'nullable|in:produk,tahu,limbah',
        ]);

        $produkId = (int) ($validated['produk_id'] ?? $validated['item_id'] ?? 0);
        if ($produkId <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ID produk wajib diisi.',
            ], 422);
        }

        $reviews = Review::with('user:id,username,avatar')
            ->where('produk_id', $produkId)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($rev) {
                return [
                    'id'          => $rev->id,
                    'produk_id'   => $rev->produk_id,
                    'user_name'   => $rev->user->username ?? 'Pelanggan',
                    'user_avatar' => $rev->user?->avatar_url,
                    'rating'      => $rev->rating,
                    'komentar'    => $rev->komentar,
                    'media_url'   => $rev->media_url,
                    'media_type'  => $rev->media_type,
                    'created_at'  => $rev->created_at->format('d M Y'),
                ];
            });

        return response()->json([
            'status' => 'success',
            'data'   => $reviews,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pesanan_id'      => 'required|integer',
            'produk_id'       => 'nullable|integer',
            'reviewable_id'   => 'nullable|integer',
            'reviewable_type' => 'nullable|in:produk,tahu,limbah',
            'rating'          => 'required|integer|min:1|max:5',
            'komentar'        => 'nullable|string|max:500',
            'media'           => MediaGuard::photoOrVideoRules(false, 5120, 20480),
        ], [
            'pesanan_id.required' => 'Pesanan ID wajib diisi.',
            'rating.required'     => 'Rating bintang wajib diisi (1-5).',
            'rating.min'          => 'Rating minimal 1 bintang.',
            'rating.max'          => 'Rating maksimal 5 bintang.',
        ]);

        $user = $request->user();

        $pesanan = Pesanan::where('id', $validated['pesanan_id'])
            ->where('user_id', $user->id)
            ->first();

        if (!$pesanan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        if (strtolower($pesanan->order_status) !== 'selesai') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda hanya bisa memberi ulasan untuk pesanan yang sudah selesai.',
            ], 422);
        }

        $produkId = (int) ($validated['produk_id'] ?? $validated['reviewable_id'] ?? 0);
        $produk = Produk::find($produkId);
        if (!$produk) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        $adaDiPesanan = $pesanan->detail()
            ->where('produk_id', $produk->id)
            ->exists();

        if (!$adaDiPesanan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda hanya bisa memberi ulasan untuk produk yang dibeli pada pesanan ini.',
            ], 422);
        }

        $sudahReview = Review::where('user_id', $user->id)
            ->where('pesanan_id', $pesanan->id)
            ->where('produk_id', $produk->id)
            ->exists();

        if ($sudahReview) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda sudah memberi ulasan untuk produk ini pada pesanan ini.',
            ], 422);
        }

        $mediaPath = null;
        $mediaType = null;
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mediaType = MediaGuard::detectMediaType($file);
            $mediaPath = $file->store('reviews', 'public');
        }

        $review = Review::create([
            'user_id'    => $user->id,
            'pesanan_id' => $pesanan->id,
            'produk_id'  => $produk->id,
            'rating'     => $validated['rating'],
            'komentar'   => $validated['komentar'] ?? null,
            'media_path' => $mediaPath,
            'media_type' => $mediaType,
        ]);

        $user->notify(new UpdatePesanan(
            "Ulasan Anda untuk {$produk->nama_produk} berhasil dikirim!",
            route('user.pesanan.show', $pesanan->kode_pesanan)
        ));

        return response()->json([
            'status'  => 'success',
            'message' => 'Ulasan berhasil dikirim. Terima kasih!',
            'data'    => $review,
        ], 201);
    }
}
