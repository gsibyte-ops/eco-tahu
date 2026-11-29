<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('kategori')
            ->where(function ($query) {
                $query->where('slug', 'like', 'limbah%')
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%limbah%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%ampas%']);
            })
            ->update([
                'tipe' => 'limbah',
                'updated_at' => $now,
            ]);

        if (!DB::table('kategori')->where('tipe', 'produk_tahu')->exists()) {
            DB::table('kategori')->insert([
                'nama_kategori' => 'Tahu',
                'slug' => 'tahu-' . time(),
                'tipe' => 'produk_tahu',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (!DB::table('kategori')->where('tipe', 'limbah')->exists()) {
            DB::table('kategori')->insert([
                'nama_kategori' => 'Limbah',
                'slug' => 'limbah-' . time(),
                'tipe' => 'limbah',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Biarkan perubahan data tipe kategori tetap aman saat rollback
    }
};
