<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        Kategori::firstOrCreate(
            ['slug' => 'tahu'],
            [
                'nama_kategori' => 'Tahu',
                'tipe' => 'produk_tahu',
            ]
        );

        Kategori::firstOrCreate(
            ['slug' => 'limbah'],
            [
                'nama_kategori' => 'Limbah',
                'tipe' => 'limbah',
            ]
        );
    }
}