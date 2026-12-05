<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'reviews';

    protected $fillable = [
        'user_id',
        'pesanan_id',
        'produk_id',
        'rating',
        'komentar',
        'media_path',
        'media_type',
    ];

    protected $appends = ['media_url', 'reviewable_id', 'reviewable_type'];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function getReviewableIdAttribute(): ?int
    {
        return $this->produk_id ? (int) $this->produk_id : null;
    }

    public function getReviewableTypeAttribute(): string
    {
        return $this->produk?->jenis === 'limbah' ? 'limbah' : 'tahu';
    }

    public function getMediaUrlAttribute(): ?string
    {
        return \App\Support\MediaGuard::toFileUrl($this->media_path);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function reviewable()
    {
        return $this->produk();
    }

    public function getBintangAttribute(): string
    {
        return "{$this->rating}/5";
    }
}
