<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'kategori_id',
        'jenis',
        'nama_produk',
        'slug',
        'deskripsi',
        'harga',
        'satuan',
        'stok',
        'gambar',
        'status',
    ];

    protected $appends = ['rating', 'reviews_count', 'gambar_url', 'jenis_label', 'nama_limbah'];

    protected $casts = [
        'harga' => 'float',
        'stok'  => 'integer',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeTahu(Builder $query): Builder
    {
        return $query->where('jenis', 'tahu');
    }

    public function scopeLimbah(Builder $query): Builder
    {
        return $query->where('jenis', 'limbah');
    }

    public function scopeJenis(Builder $query, ?string $jenis): Builder
    {
        $val = strtolower(trim((string) $jenis));
        if (in_array($val, ['tahu', 'limbah'], true)) {
            return $query->where('jenis', $val);
        }
        return $query;
    }

    public function isLimbah(): bool
    {
        return $this->jenis === 'limbah';
    }

    public function getJenisLabelAttribute(): string
    {
        return $this->jenis === 'limbah' ? 'Produk Limbah' : 'Olahan Tahu';
    }

    public function getNamaLimbahAttribute(): string
    {
        return (string) $this->nama_produk;
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (!$this->gambar) {
            return null;
        }
        if (str_starts_with($this->gambar, 'http://') || str_starts_with($this->gambar, 'https://')) {
            return $this->gambar;
        }
        $clean = ltrim(str_replace('storage/', '', $this->gambar), '/');
        return url('/files/' . $clean);
    }

    public function getRatingAttribute(): float
    {
        return $this->averageRating();
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->reviewCount();
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'produk_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'produk_id');
    }

    public function averageRating(): float
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            return round((float) ($this->attributes['reviews_avg_rating'] ?? 0), 1);
        }

        return round((float) ($this->reviews()->avg('rating') ?? 0), 1);
    }

    public function reviewCount(): int
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) ($this->attributes['reviews_count'] ?? 0);
        }

        return $this->reviews()->count();
    }
}
