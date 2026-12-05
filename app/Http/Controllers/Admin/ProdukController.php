<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $jenis = strtolower(trim((string) $request->query('jenis', '')));
        if (!in_array($jenis, ['tahu', 'limbah'], true)) {
            $jenis = '';
        }

        $query = Produk::with('kategori')->orderByDesc('id');

        if ($jenis !== '') {
            $query->where('jenis', $jenis);
        }

        if ($request->filled('status') && in_array($request->status, ['aktif', 'nonaktif'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($w) use ($q) {
                $w->where('nama_produk', 'like', "%{$q}%")
                    ->orWhereHas('kategori', fn ($k) => $k->where('nama_kategori', 'like', "%{$q}%"));
            });
        }

        $produk = $query->paginate(10)->withQueryString();

        $kategori = Kategori::orderBy('tipe')->orderBy('nama_kategori')->get();

        $stats = [
            'all'         => Produk::count(),
            'tahu'        => Produk::tahu()->count(),
            'limbah'      => Produk::limbah()->count(),
            'stok_rendah' => Produk::where('stok', '<=', 10)->count(),
        ];

        $produkJson = Produk::with('kategori')->orderByDesc('id')->get()->map(function (Produk $p) {
            return [
                'id'            => $p->id,
                'jenis'         => $p->jenis,
                'jenis_label'   => $p->jenis_label,
                'nama_produk'   => $p->nama_produk,
                'kategori_id'   => $p->kategori_id,
                'kategori_nama' => $p->kategori->nama_kategori ?? '-',
                'harga'         => (int) round((float) $p->harga),
                'stok'          => (int) $p->stok,
                'satuan'        => $p->satuan ?: ($p->jenis === 'limbah' ? 'kg' : 'pcs'),
                'deskripsi'     => $p->deskripsi,
                'gambar'        => $p->gambar_url,
                'status'        => $p->status,
            ];
        })->values();

        $kategoriJson = $kategori->map(fn (Kategori $k) => [
            'id'            => $k->id,
            'nama_kategori' => $k->nama_kategori,
            'tipe'          => $k->tipe,
            'jenis'         => $k->tipe === 'limbah' ? 'limbah' : 'tahu',
        ])->values();

        return view('admin.produk.index', compact(
            'produk',
            'kategori',
            'kategoriJson',
            'produkJson',
            'jenis',
            'stats'
        ));
    }

    public function create()
    {
        return redirect()->route('admin.produk.index')->with('open_modal', 'create');
    }

    public function store(Request $request)
    {
        $jenis = $request->input('jenis', 'tahu');
        $kategoriTipe = $jenis === 'limbah' ? 'limbah' : 'produk_tahu';

        $validator = Validator::make($request->all(), [
            'jenis'       => 'required|in:tahu,limbah',
            'nama_produk' => [
                'required', 'string', 'min:3', 'max:150',
                'regex:/^[a-zA-Z0-9\s\-()]+$/',
                Rule::unique('produk', 'nama_produk'),
            ],
            'kategori_id' => ['required', Rule::exists('kategori', 'id')->where('tipe', $kategoriTipe)],
            'harga'       => 'required|numeric|min:100|max:99999999',
            'stok'        => 'required|integer|min:1|max:999999',
            'satuan'      => 'required|string|max:20',
            'deskripsi'   => 'nullable|string|max:1000',
            'gambar'      => \App\Support\MediaGuard::imageRules(false, 2048),
            'status'      => 'required|in:aktif,nonaktif',
        ], [
            'jenis.required'       => 'Jenis produk wajib dipilih (Olahan Tahu atau Limbah).',
            'jenis.in'             => 'Jenis produk tidak valid.',
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.regex'    => 'Nama produk hanya boleh huruf, angka, spasi, atau tanda hubung.',
            'nama_produk.unique'   => 'Nama produk ini sudah ada. Gunakan nama lain.',
            'nama_produk.min'      => 'Nama produk minimal 3 karakter.',
            'nama_produk.max'      => 'Nama produk maksimal 150 karakter.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists'   => 'Kategori tidak cocok dengan jenis produk yang dipilih.',
            'harga.required'       => 'Harga wajib diisi.',
            'harga.numeric'        => 'Harga harus berupa angka.',
            'harga.min'            => 'Harga minimal Rp 100.',
            'stok.required'        => 'Stok wajib diisi.',
            'stok.integer'         => 'Stok harus berupa angka bulat.',
            'stok.min'             => 'Stok minimal 1. Kalau stok habis, ubah lewat menu Edit.',
            'satuan.required'      => 'Satuan wajib diisi (contoh: pcs, bungkus, kg, karung).',
            'gambar.image'         => 'File harus berupa gambar.',
            'gambar.mimes'         => 'Format gambar harus JPG, PNG, atau WEBP.',
            'gambar.max'           => 'Ukuran gambar maksimal 2MB.',
            'status.required'      => 'Status wajib dipilih.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()
                ->with('open_modal', 'create');
        }

        $data = $request->only(['jenis', 'kategori_id', 'nama_produk', 'harga', 'stok', 'satuan', 'deskripsi', 'status']);
        $data['slug'] = Str::slug($request->nama_produk) . '-' . time();

        if ($request->hasFile('gambar')) {
            $folder = $data['jenis'] === 'limbah' ? 'limbah' : 'produk-tahu';
            $data['gambar'] = $request->file('gambar')->store($folder, 'public');
        }

        Produk::create($data);

        return redirect()->route('admin.produk.index', ['jenis' => $data['jenis']])
            ->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(Produk $produk)
    {
        return redirect()->route('admin.produk.index')
            ->with('open_modal', 'edit')
            ->with('edit_id', $produk->id);
    }

    public function update(Request $request, Produk $produk)
    {
        $jenis = $request->input('jenis', $produk->jenis);
        $kategoriTipe = $jenis === 'limbah' ? 'limbah' : 'produk_tahu';

        $validator = Validator::make($request->all(), [
            'jenis'        => 'required|in:tahu,limbah',
            'nama_produk'  => [
                'required', 'string', 'min:3', 'max:150',
                'regex:/^[a-zA-Z0-9\s\-()]+$/',
                Rule::unique('produk', 'nama_produk')->ignore($produk->id),
            ],
            'kategori_id'  => ['required', Rule::exists('kategori', 'id')->where('tipe', $kategoriTipe)],
            'harga'        => 'required|numeric|min:100|max:99999999',
            'stok'         => 'required|integer|min:0|max:999999',
            'satuan'       => 'required|string|max:20',
            'deskripsi'    => 'nullable|string|max:1000',
            'gambar'       => \App\Support\MediaGuard::imageRules(false, 2048),
            'status'       => 'required|in:aktif,nonaktif',
            'hapus_gambar' => 'nullable|in:0,1',
        ], [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.regex'    => 'Nama produk hanya boleh huruf, angka, spasi, atau tanda hubung.',
            'nama_produk.unique'   => 'Nama produk ini sudah ada. Gunakan nama lain.',
            'kategori_id.exists'   => 'Kategori tidak cocok dengan jenis produk yang dipilih.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()
                ->with('open_modal', 'edit')
                ->with('edit_id', $produk->id);
        }

        $data = $request->only(['jenis', 'kategori_id', 'nama_produk', 'harga', 'stok', 'satuan', 'deskripsi', 'status']);
        if ($produk->nama_produk !== $request->nama_produk) {
            $data['slug'] = Str::slug($request->nama_produk) . '-' . time();
        }

        if ($request->hasFile('gambar')) {
            if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
                Storage::disk('public')->delete($produk->gambar);
            }
            $folder = $data['jenis'] === 'limbah' ? 'limbah' : 'produk-tahu';
            $data['gambar'] = $request->file('gambar')->store($folder, 'public');
        } elseif ($request->input('hapus_gambar') == '1') {
            if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
                Storage::disk('public')->delete($produk->gambar);
            }
            $data['gambar'] = null;
        }

        $produk->update($data);

        return redirect()->route('admin.produk.index')
            ->with('success', 'Produk berhasil diperbarui!');
    }

    public function destroy(Produk $produk)
    {
        if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
            Storage::disk('public')->delete($produk->gambar);
        }

        $produk->delete();

        return redirect()->route('admin.produk.index')
            ->with('success', 'Produk berhasil dihapus!');
    }

    public function redirectTahu()
    {
        return redirect()->route('admin.produk.index', ['jenis' => 'tahu']);
    }

    public function redirectLimbah()
    {
        return redirect()->route('admin.produk.index', ['jenis' => 'limbah']);
    }
}
