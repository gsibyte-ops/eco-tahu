<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';
    protected $fillable = [
        'pesanan_id', 'item_type', 'item_id', 'nama_item',
        'harga_satuan', 'jumlah', 'subtotal',
    ];

    protected $appends = ['gambar', 'gambar_url'];

    public function getGambarAttribute(): ?string
    {
        return $this->item?->gambar;
    }

    public function getGambarUrlAttribute(): ?string
    {
        $gambar = $this->item?->gambar;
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

    public function item()
    {
        return $this->morphTo();
    }
}