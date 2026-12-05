<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            if (!Schema::hasColumn('pesanan', 'nomor_invoice')) {
                $table->string('nomor_invoice', 40)->nullable()->unique()->after('kode_pesanan');
            }
            if (!Schema::hasColumn('pesanan', 'kode_unik')) {
                $table->unsignedSmallInteger('kode_unik')->default(0)->after('ongkir');
            }
        });

        // Backfill nomor_invoice untuk seluruh pesanan lama yang belum memilikinya
        $rows = DB::table('pesanan')->whereNull('nomor_invoice')->orderBy('id')->get(['id', 'tanggal_order', 'created_at']);
        foreach ($rows as $row) {
            $ts = $row->tanggal_order ?: $row->created_at;
            $ym = $ts ? date('Ym', strtotime((string) $ts)) : date('Ym');
            $invoiceNo = sprintf('INV/ET/%s/%05d', $ym, (int) $row->id);

            DB::table('pesanan')->where('id', $row->id)->update([
                'nomor_invoice' => $invoiceNo,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            if (Schema::hasColumn('pesanan', 'nomor_invoice')) {
                $table->dropUnique(['nomor_invoice']);
                $table->dropColumn('nomor_invoice');
            }
            if (Schema::hasColumn('pesanan', 'kode_unik')) {
                $table->dropColumn('kode_unik');
            }
        });
    }
};
