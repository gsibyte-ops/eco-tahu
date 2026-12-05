<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    protected $fillable = [
        'pesanan_id',
        'produk_id',
        'jenis_produk',
        'nama_item',
        'harga_satuan',
        'jumlah',
        'subtotal',
    ];

    protected $appends = ['gambar', 'gambar_url', 'item_id', 'item_type'];

    public function getItemIdAttribute(): ?int
    {
        return $this->produk_id ? (int) $this->produk_id : null;
    }

    public function getItemTypeAttribute(): string
    {
        return $this->jenis_produk === 'limbah' ? 'limbah' : 'tahu';
    }

    public function getGambarAttribute(): ?string
    {
        return $this->produk?->gambar;
    }

    public function getGambarUrlAttribute(): ?string
    {
        $gambar = $this->produk?->gambar;
        if (!$gambar) {
            return null;
        }
        if (str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://')) {
            return $gambar;
        }
        $clean = ltrim(str_replace('storage/', '', $gambar), '/');
        return url('/files/' . $clean);
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function item()
    {
        return $this->produk();
    }
}
