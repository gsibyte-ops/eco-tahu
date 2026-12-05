<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel terpadu `produk` (menggabungkan `produk_tahu` dan `limbah`)
        if (!Schema::hasTable('produk')) {
            Schema::create('produk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
                $table->enum('jenis', ['tahu', 'limbah'])->default('tahu')->index();
                $table->string('nama_produk')->unique();
                $table->string('slug')->unique();
                $table->text('deskripsi')->nullable();
                $table->decimal('harga', 12, 2);
                $table->integer('stok')->default(0);
                $table->string('satuan', 30)->default('pcs');
                $table->string('gambar')->nullable();
                $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
                $table->timestamps();
            });
        }

        $tahuMap = [];
        $limbahMap = [];
        $usedNames = [];
        $usedSlugs = [];

        // 2. Migrasikan semua baris `produk_tahu` (pertahankan ID asli)
        if (Schema::hasTable('produk_tahu')) {
            $tahuRows = DB::table('produk_tahu')->orderBy('id')->get();
            foreach ($tahuRows as $row) {
                $nama = trim((string) $row->nama_produk);
                $slug = trim((string) $row->slug);

                if (isset($usedNames[strtolower($nama)])) {
                    $nama .= ' (' . $row->id . ')';
                }
                if (isset($usedSlugs[strtolower($slug)])) {
                    $slug .= '-' . $row->id;
                }

                $usedNames[strtolower($nama)] = true;
                $usedSlugs[strtolower($slug)] = true;

                DB::table('produk')->insert([
                    'id'          => $row->id,
                    'kategori_id' => $row->kategori_id,
                    'jenis'       => 'tahu',
                    'nama_produk' => $nama,
                    'slug'        => $slug,
                    'deskripsi'   => $row->deskripsi,
                    'harga'       => $row->harga,
                    'stok'        => $row->stok ?? 0,
                    'satuan'      => $row->satuan ?: 'pcs',
                    'gambar'      => $row->gambar,
                    'status'      => $row->status ?: 'aktif',
                    'created_at'  => $row->created_at,
                    'updated_at'  => $row->updated_at,
                ]);

                $tahuMap[(int) $row->id] = (int) $row->id;
            }
        }

        // 3. Migrasikan semua baris `limbah` ke tabel `produk` dengan `jenis = 'limbah'`
        if (Schema::hasTable('limbah')) {
            $limbahRows = DB::table('limbah')->orderBy('id')->get();
            foreach ($limbahRows as $row) {
                $nama = trim((string) $row->nama_limbah);
                $slug = trim((string) $row->slug);

                if (isset($usedNames[strtolower($nama)])) {
                    $nama .= ' (Limbah ' . $row->id . ')';
                }
                if (isset($usedSlugs[strtolower($slug)])) {
                    $slug .= '-limbah-' . $row->id;
                }

                $usedNames[strtolower($nama)] = true;
                $usedSlugs[strtolower($slug)] = true;

                $newId = DB::table('produk')->insertGetId([
                    'kategori_id' => $row->kategori_id,
                    'jenis'       => 'limbah',
                    'nama_produk' => $nama,
                    'slug'        => $slug,
                    'deskripsi'   => $row->deskripsi,
                    'harga'       => $row->harga,
                    'stok'        => $row->stok ?? 0,
                    'satuan'      => $row->satuan ?: 'kg',
                    'gambar'      => $row->gambar,
                    'status'      => $row->status ?: 'aktif',
                    'created_at'  => $row->created_at,
                    'updated_at'  => $row->updated_at,
                ]);

                $limbahMap[(int) $row->id] = (int) $newId;
            }
        }

        // 4. Upgrade `detail_pesanan`: ganti polimorfik (item_type, item_id) -> FK `produk_id` + snapshot `jenis_produk`
        if (Schema::hasTable('detail_pesanan') && !Schema::hasColumn('detail_pesanan', 'produk_id')) {
            Schema::table('detail_pesanan', function (Blueprint $table) {
                $table->unsignedBigInteger('produk_id')->nullable()->after('pesanan_id');
                $table->enum('jenis_produk', ['tahu', 'limbah'])->default('tahu')->after('produk_id');
            });

            $details = DB::table('detail_pesanan')->get();
            foreach ($details as $d) {
                $rawType = strtolower((string) ($d->item_type ?? ''));
                $isLimbah = str_contains($rawType, 'limbah');
                $oldId = (int) ($d->item_id ?? 0);
                $newProdukId = $isLimbah
                    ? ($limbahMap[$oldId] ?? null)
                    : ($tahuMap[$oldId] ?? null);

                DB::table('detail_pesanan')->where('id', $d->id)->update([
                    'produk_id'    => $newProdukId,
                    'jenis_produk' => $isLimbah ? 'limbah' : 'tahu',
                ]);
            }

            Schema::table('detail_pesanan', function (Blueprint $table) {
                $table->foreign('produk_id')->references('id')->on('produk')->nullOnDelete();
                $table->index('produk_id');
            });

            Schema::table('detail_pesanan', function (Blueprint $table) {
                if (Schema::hasColumn('detail_pesanan', 'item_type')) {
                    try {
                        $table->dropIndex(['item_type', 'item_id']);
                    } catch (\Throwable $e) {
                        // Index sudah tidak ada
                    }
                    $table->dropColumn(['item_type', 'item_id']);
                }
            });
        }

        // 5. Upgrade `reviews`: ganti polimorfik (reviewable_type, reviewable_id) -> FK `produk_id`
        if (Schema::hasTable('reviews') && !Schema::hasColumn('reviews', 'produk_id')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->unsignedBigInteger('produk_id')->nullable()->after('pesanan_id');
            });

            $reviews = DB::table('reviews')->get();
            foreach ($reviews as $r) {
                $rawType = strtolower((string) ($r->reviewable_type ?? ''));
                $isLimbah = str_contains($rawType, 'limbah');
                $oldId = (int) ($r->reviewable_id ?? 0);
                $newProdukId = $isLimbah
                    ? ($limbahMap[$oldId] ?? null)
                    : ($tahuMap[$oldId] ?? null);

                if ($newProdukId) {
                    DB::table('reviews')->where('id', $r->id)->update(['produk_id' => $newProdukId]);
                } else {
                    DB::table('reviews')->where('id', $r->id)->delete();
                }
            }

            // Hapus duplikat jika ada sebelum pasang unique constraint baru
            $seenReviews = [];
            foreach (DB::table('reviews')->orderBy('id')->get() as $r) {
                $key = "{$r->user_id}-{$r->pesanan_id}-{$r->produk_id}";
                if (isset($seenReviews[$key])) {
                    DB::table('reviews')->where('id', $r->id)->delete();
                } else {
                    $seenReviews[$key] = true;
                }
            }

            // Pasang unique & FK baru terlebih dahulu agar MySQL tidak menolak drop index lama yang dipakai FK
            Schema::table('reviews', function (Blueprint $table) {
                $table->unsignedBigInteger('produk_id')->nullable(false)->change();
                $table->foreign('produk_id')->references('id')->on('produk')->cascadeOnDelete();
                $table->unique(['user_id', 'pesanan_id', 'produk_id'], 'unique_review_per_pesanan_produk');
            });

            Schema::table('reviews', function (Blueprint $table) {
                try {
                    $table->dropUnique('unique_review_per_pesanan');
                } catch (\Throwable $e) {
                }
                try {
                    $table->dropIndex(['reviewable_type', 'reviewable_id']);
                } catch (\Throwable $e) {
                }
                if (Schema::hasColumn('reviews', 'reviewable_type')) {
                    $table->dropColumn(['reviewable_type', 'reviewable_id']);
                }
            });
        }

        // 6. Upgrade `cart_items`: ganti (item_type, item_id) -> FK `produk_id`
        if (Schema::hasTable('cart_items') && !Schema::hasColumn('cart_items', 'produk_id')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->unsignedBigInteger('produk_id')->nullable()->after('user_id');
            });

            $cartRows = DB::table('cart_items')->get();
            foreach ($cartRows as $c) {
                $rawType = strtolower((string) ($c->item_type ?? ''));
                $isLimbah = str_contains($rawType, 'limbah');
                $oldId = (int) ($c->item_id ?? 0);
                $newProdukId = $isLimbah
                    ? ($limbahMap[$oldId] ?? null)
                    : ($tahuMap[$oldId] ?? null);

                if ($newProdukId) {
                    DB::table('cart_items')->where('id', $c->id)->update(['produk_id' => $newProdukId]);
                } else {
                    DB::table('cart_items')->where('id', $c->id)->delete();
                }
            }

            // Gabungkan jika ada duplikat (user_id, produk_id)
            $seenCart = [];
            foreach (DB::table('cart_items')->orderBy('id')->get() as $c) {
                $key = "{$c->user_id}-{$c->produk_id}";
                if (isset($seenCart[$key])) {
                    DB::table('cart_items')->where('id', $seenCart[$key])->increment('qty', (int) $c->qty);
                    DB::table('cart_items')->where('id', $c->id)->delete();
                } else {
                    $seenCart[$key] = $c->id;
                }
            }

            Schema::table('cart_items', function (Blueprint $table) {
                $table->unsignedBigInteger('produk_id')->nullable(false)->change();
                $table->foreign('produk_id')->references('id')->on('produk')->cascadeOnDelete();
                $table->unique(['user_id', 'produk_id'], 'cart_items_user_produk_unique');
            });

            Schema::table('cart_items', function (Blueprint $table) {
                try {
                    $table->dropUnique('cart_items_user_item_unique');
                } catch (\Throwable $e) {
                }
                if (Schema::hasColumn('cart_items', 'item_type')) {
                    $table->dropColumn(['item_type', 'item_id']);
                }
            });
        }

        // 7. Hapus tabel lama `produk_tahu` dan `limbah` setelah seluruh data & relasi termigrasi
        Schema::dropIfExists('produk_tahu');
        Schema::dropIfExists('limbah');
    }

    public function down(): void
    {
        // Migration penyatuan struktur 3NF (irreversible untuk data gabungan secara otomatis)
    }
};
