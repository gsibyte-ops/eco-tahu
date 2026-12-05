<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\Produk;
use App\Models\User;

class CartStore
{
    public static function normalizeType(string $raw): string
    {
        $val = strtolower(trim($raw));
        if ($val === 'limbah') {
            return 'limbah';
        }
        return 'produk';
    }

    public static function parseKey(string $key): ?array
    {
        $clean = strtolower(trim($key));
        if (preg_match('/^(produk|tahu|limbah)_(\d+)$/', $clean, $m)) {
            return [
                'type' => self::normalizeType($m[1]),
                'id'   => (int) $m[2],
            ];
        }
        if (ctype_digit($clean) && (int) $clean > 0) {
            return [
                'type' => 'produk',
                'id'   => (int) $clean,
            ];
        }
        return null;
    }

    public static function getCartForUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $rows = CartItem::with('produk')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $cart = [];

        foreach ($rows as $row) {
            $model = $row->produk;

            if (!$model || $model->status !== 'aktif' || (int) $model->stok <= 0) {
                $row->delete();
                continue;
            }

            $qty = max(1, (int) $row->qty);
            if ($qty > (int) $model->stok) {
                $qty = (int) $model->stok;
                $row->qty = $qty;
                $row->save();
            }

            $jenis = $model->jenis === 'limbah' ? 'limbah' : 'tahu';
            $type = $jenis === 'limbah' ? 'limbah' : 'produk';
            $gambarUrl = $model->gambar_url ?? '';

            $key = 'produk_' . $model->id;
            $cart[$key] = [
                'type'        => $type,
                'jenis'       => $jenis,
                'mobile_type' => $jenis,
                'id'          => (int) $model->id,
                'produk_id'   => (int) $model->id,
                'kategori_id' => (int) ($model->kategori_id ?? 0),
                'nama'        => (string) $model->nama_produk,
                'slug'        => (string) ($model->slug ?? ''),
                'deskripsi'   => (string) ($model->deskripsi ?? ''),
                'harga'       => (int) round((float) $model->harga),
                'qty'         => $qty,
                'gambar'      => $model->gambar,
                'gambar_url'  => $gambarUrl,
                'satuan'      => $model->satuan ?: ($jenis === 'limbah' ? 'kg' : 'pcs'),
                'stok_max'    => (int) $model->stok,
            ];
        }

        return $cart;
    }

    public static function countForUser(?User $user): int
    {
        if (!$user) {
            return 0;
        }
        return (int) CartItem::where('user_id', $user->id)->count();
    }

    public static function addItem(User $user, string $rawType, int $produkId, int $qty = 1): array
    {
        $model = Produk::where('status', 'aktif')->find($produkId);

        if (!$model) {
            return [
                'status'  => 404,
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ];
        }

        $existing = CartItem::where('user_id', $user->id)
            ->where('produk_id', $model->id)
            ->first();

        $newQty = ($existing ? (int) $existing->qty : 0) + max(1, $qty);
        if ($newQty > (int) $model->stok) {
            return [
                'status'  => 422,
                'success' => false,
                'message' => 'Stok tidak mencukupi. Sisa: ' . $model->stok,
            ];
        }

        if ($existing) {
            $existing->qty = $newQty;
            $existing->save();
        } else {
            CartItem::create([
                'user_id'   => $user->id,
                'produk_id' => $model->id,
                'qty'       => $newQty,
            ]);
        }

        return [
            'status'     => 200,
            'success'    => true,
            'message'    => $model->nama_produk . ' ditambahkan ke keranjang!',
            'cart_count' => self::countForUser($user),
        ];
    }

    public static function updateQty(User $user, string $rawType, int $produkId, int $qty): array
    {
        $existing = CartItem::where('user_id', $user->id)
            ->where('produk_id', $produkId)
            ->first();

        if (!$existing) {
            return [
                'status'  => 404,
                'success' => false,
                'message' => 'Item tidak ditemukan',
            ];
        }

        $model = Produk::where('status', 'aktif')->find($produkId);

        if (!$model || (int) $model->stok <= 0) {
            $existing->delete();
            return [
                'status'  => 404,
                'success' => false,
                'message' => 'Produk sudah tidak tersedia',
            ];
        }

        if ($qty > (int) $model->stok) {
            return [
                'status'  => 422,
                'success' => false,
                'message' => 'Stok tidak mencukupi. Maksimal: ' . $model->stok,
            ];
        }

        $existing->qty = max(1, $qty);
        $existing->save();

        $cart = self::getCartForUser($user);

        return [
            'status'        => 200,
            'success'       => true,
            'message'       => 'Keranjang diupdate',
            'subtotal'      => collect($cart)->sum(fn ($i) => $i['harga'] * $i['qty']),
            'item_subtotal' => (int) round((float) $model->harga) * $existing->qty,
            'cart_count'    => count($cart),
        ];
    }

    public static function removeItem(User $user, string $rawType, int $produkId): array
    {
        CartItem::where('user_id', $user->id)
            ->where('produk_id', $produkId)
            ->delete();

        return [
            'status'     => 200,
            'success'    => true,
            'message'    => 'Item dihapus dari keranjang',
            'cart_count' => self::countForUser($user),
        ];
    }

    public static function clearUser(?User $user): void
    {
        if (!$user) {
            return;
        }
        CartItem::where('user_id', $user->id)->delete();
    }
}
