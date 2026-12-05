<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProdukController extends Controller
{
    /**
     * GET /api/produk?jenis=tahu|limbah&kategori_id=&q=
     */
    public function index(Request $request)
    {
        $query = Produk::with('kategori')
            ->aktif()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        $jenis = strtolower(trim((string) $request->query('jenis', '')));
        if (in_array($jenis, ['tahu', 'limbah'], true)) {
            $query->where('jenis', $jenis);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', (int) $request->query('kategori_id'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where('nama_produk', 'like', "%{$q}%");
        }

        $produk = $query
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk',
            'data'    => $produk,
        ], 200);
    }

    /**
     * Backward-compatible alias: GET /api/produk-tahu
     */
    public function tahuIndex()
    {
        $produk = Produk::with('kategori')
            ->aktif()
            ->tahu()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk tahu',
            'data'    => $produk,
        ], 200);
    }

    /**
     * Backward-compatible alias: GET /api/limbah
     */
    public function limbahIndex()
    {
        $limbah = Produk::with('kategori')
            ->aktif()
            ->limbah()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk limbah',
            'data'    => $limbah,
        ], 200);
    }

    /**
     * GET /api/produk/{id}
     */
    public function show($id)
    {
        $produk = Produk::with('kategori')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $produk,
        ], 200);
    }

    /**
     * POST /api/produk (Admin)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'jenis'       => 'nullable|in:tahu,limbah',
            'kategori_id' => 'required|exists:kategori,id',
            'nama_produk' => 'required|string|min:3|max:150',
            'harga'       => 'required|numeric|min:100|max:99999999',
            'stok'        => 'required|integer|min:0|max:999999',
            'satuan'      => 'nullable|string|max:20',
            'deskripsi'   => 'nullable|string|max:1000',
            'status'      => 'required|in:aktif,nonaktif',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only([
            'kategori_id', 'nama_produk', 'harga',
            'stok', 'satuan', 'deskripsi', 'status',
        ]);
        $data['jenis'] = $request->input('jenis', 'tahu');
        $data['satuan'] = $data['satuan'] ?: ($data['jenis'] === 'limbah' ? 'kg' : 'pcs');
        $data['slug'] = Str::slug($request->nama_produk) . '-' . time();

        $produk = Produk::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan',
            'data'    => $produk->load('kategori'),
        ], 201);
    }

    /**
     * PUT/PATCH /api/produk/{id} (Admin)
     */
    public function update(Request $request, $id)
    {
        $produk = Produk::find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'jenis'       => 'sometimes|in:tahu,limbah',
            'kategori_id' => 'sometimes|required|exists:kategori,id',
            'nama_produk' => 'sometimes|required|string|min:3|max:150',
            'harga'       => 'sometimes|required|numeric|min:100|max:99999999',
            'stok'        => 'sometimes|required|integer|min:0|max:999999',
            'satuan'      => 'nullable|string|max:20',
            'deskripsi'   => 'nullable|string|max:1000',
            'status'      => 'sometimes|required|in:aktif,nonaktif',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only([
            'jenis', 'kategori_id', 'nama_produk', 'harga',
            'stok', 'satuan', 'deskripsi', 'status',
        ]);

        if ($request->filled('nama_produk') && $request->nama_produk !== $produk->nama_produk) {
            $data['slug'] = Str::slug($request->nama_produk) . '-' . time();
        }

        $produk->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui',
            'data'    => $produk->fresh()->load('kategori'),
        ], 200);
    }

    /**
     * DELETE /api/produk/{id} (Admin)
     */
    public function destroy($id)
    {
        $produk = Produk::find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
            Storage::disk('public')->delete($produk->gambar);
        }

        $produk->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus',
        ], 200);
    }
}
