<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\CartStore;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $user->loadMissing('role');

        if ($user->isAdmin() || (int) $user->role_id === 1) {
            return response()->json([
                'success'    => true,
                'items'      => [],
                'cart_count' => 0,
            ]);
        }

        $items = array_values(CartStore::getCartForUser($user));

        return response()->json([
            'success'    => true,
            'items'      => $items,
            'cart_count' => count($items),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'produk_id' => 'nullable|integer|min:1',
            'item_id'   => 'nullable|integer|min:1',
            'item_type' => 'nullable|in:tahu,produk,limbah',
            'qty'       => 'nullable|integer|min:1',
        ]);

        $produkId = (int) ($validated['produk_id'] ?? $validated['item_id'] ?? 0);
        if ($produkId <= 0) {
            return response()->json(['success' => false, 'message' => 'ID produk wajib diisi.'], 422);
        }

        $res = CartStore::addItem(
            $request->user(),
            $validated['item_type'] ?? 'produk',
            $produkId,
            (int) ($validated['qty'] ?? 1)
        );

        return response()->json($res, $res['status']);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'produk_id' => 'nullable|integer|min:1',
            'item_id'   => 'nullable|integer|min:1',
            'item_type' => 'nullable|in:tahu,produk,limbah',
            'qty'       => 'required|integer|min:1',
        ]);

        $produkId = (int) ($validated['produk_id'] ?? $validated['item_id'] ?? 0);
        if ($produkId <= 0) {
            return response()->json(['success' => false, 'message' => 'ID produk wajib diisi.'], 422);
        }

        $res = CartStore::updateQty(
            $request->user(),
            $validated['item_type'] ?? 'produk',
            $produkId,
            (int) $validated['qty']
        );

        return response()->json($res, $res['status']);
    }

    public function removeItem(Request $request)
    {
        $validated = $request->validate([
            'produk_id' => 'nullable|integer|min:1',
            'item_id'   => 'nullable|integer|min:1',
            'item_type' => 'nullable|in:tahu,produk,limbah',
        ]);

        $produkId = (int) ($validated['produk_id'] ?? $validated['item_id'] ?? 0);
        if ($produkId <= 0) {
            return response()->json(['success' => false, 'message' => 'ID produk wajib diisi.'], 422);
        }

        $res = CartStore::removeItem(
            $request->user(),
            $validated['item_type'] ?? 'produk',
            $produkId
        );

        return response()->json($res, $res['status']);
    }

    public function clear(Request $request)
    {
        CartStore::clearUser($request->user());

        return response()->json([
            'success'    => true,
            'message'    => 'Keranjang dikosongkan',
            'cart_count' => 0,
        ]);
    }
}
