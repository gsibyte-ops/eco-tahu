<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'kategori';
    protected $fillable = ['nama_kategori', 'slug', 'tipe'];

    public function produk()
    {
        return $this->hasMany(Produk::class, 'kategori_id');
    }

    public function produkTahu()
    {
        return $this->hasMany(Produk::class, 'kategori_id')->where('jenis', 'tahu');
    }

    public function limbah()
    {
        return $this->hasMany(Produk::class, 'kategori_id')->where('jenis', 'limbah');
    }
}
