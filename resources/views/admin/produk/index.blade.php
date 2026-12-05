@extends('layouts.admin')
@section('title', 'Kelola Produk')
@section('page-title', 'Kelola Produk')

@push('styles')
<style>
    body.modal-active #adminSidebar { display: none !important; }
    body.modal-active .sticky.top-0 { display: none !important; }
    body.modal-active .lg\:ml-\[17rem\] { margin-left: 0 !important; }
</style>
@endpush

@section('content')

@if (session('success'))
    <div class="mb-4 px-4 py-3 rounded-xl text-sm"
         style="background: rgb(var(--success-soft) / 0.6); border: 1px solid rgb(var(--success) / 0.3); color: rgb(var(--success));">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 px-4 py-3 rounded-xl text-sm"
         style="background: rgb(var(--danger-soft) / 0.6); border: 1px solid rgb(var(--danger) / 0.3); color: rgb(var(--danger));">
        {{ session('error') }}
    </div>
@endif

{{-- KPI CARDS --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="{{ route('admin.produk.index') }}"
       class="glass-card p-4 transition hover:-translate-y-0.5 {{ $jenis === '' ? 'ring-2 ring-emerald-500/50' : '' }}"
       style="border-top: 3px solid rgb(var(--brand));">
        <p class="text-[11px] font-bold uppercase tracking-wider txt-muted">Total Produk</p>
        <p class="text-2xl font-extrabold txt-primary mt-1 tabular-nums">{{ $stats['all'] }}</p>
    </a>
    <a href="{{ route('admin.produk.index', ['jenis' => 'tahu']) }}"
       class="glass-card p-4 transition hover:-translate-y-0.5 {{ $jenis === 'tahu' ? 'ring-2 ring-emerald-500/50' : '' }}"
       style="border-top: 3px solid rgb(var(--success));">
        <p class="text-[11px] font-bold uppercase tracking-wider txt-muted">Produk Tahu</p>
        <p class="text-2xl font-extrabold txt-primary mt-1 tabular-nums">{{ $stats['tahu'] }}</p>
    </a>
    <a href="{{ route('admin.produk.index', ['jenis' => 'limbah']) }}"
       class="glass-card p-4 transition hover:-translate-y-0.5 {{ $jenis === 'limbah' ? 'ring-2 ring-amber-500/50' : '' }}"
       style="border-top: 3px solid rgb(var(--warning));">
        <p class="text-[11px] font-bold uppercase tracking-wider txt-muted">Produk Limbah</p>
        <p class="text-2xl font-extrabold txt-primary mt-1 tabular-nums">{{ $stats['limbah'] }}</p>
    </a>
    <div class="glass-card p-4" style="border-top: 3px solid rgb(var(--danger));">
        <p class="text-[11px] font-bold uppercase tracking-wider txt-muted">Stok Menipis (&le; 10)</p>
        <p class="text-2xl font-extrabold mt-1 tabular-nums" style="color: rgb(var(--danger));">{{ $stats['stok_rendah'] }}</p>
    </div>
</div>

{{-- HEADER + TABS + FILTER --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.produk.index', array_filter(['q' => request('q'), 'status' => request('status')])) }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $jenis === '' ? 'text-white shadow-sm' : 'glass-card txt-secondary hover:txt-primary' }}"
           @if($jenis === '') style="background: var(--gradient-brand);" @endif>
            Semua ({{ $stats['all'] }})
        </a>
        <a href="{{ route('admin.produk.index', array_filter(['jenis' => 'tahu', 'q' => request('q'), 'status' => request('status')])) }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $jenis === 'tahu' ? 'text-white shadow-sm' : 'glass-card txt-secondary hover:txt-primary' }}"
           @if($jenis === 'tahu') style="background: var(--gradient-brand);" @endif>
            Produk Tahu ({{ $stats['tahu'] }})
        </a>
        <a href="{{ route('admin.produk.index', array_filter(['jenis' => 'limbah', 'q' => request('q'), 'status' => request('status')])) }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $jenis === 'limbah' ? 'text-white shadow-sm' : 'glass-card txt-secondary hover:txt-primary' }}"
           @if($jenis === 'limbah') style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);" @endif>
            Produk Limbah ({{ $stats['limbah'] }})
        </a>
    </div>

    <button type="button" onclick="openCreateModal()" class="btn-primary shrink-0">
        + Tambah Produk
    </button>
</div>

{{-- SEARCH & STATUS FILTER --}}
<form method="GET" action="{{ route('admin.produk.index') }}" class="glass-card !overflow-visible p-4 mb-5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center relative z-20">
    @if ($jenis !== '')
        <input type="hidden" name="jenis" value="{{ $jenis }}">
    @endif
    <div class="flex-1">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk atau kategori..."
               class="w-full px-4 py-2 text-sm rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
               style="color: rgb(var(--text-primary));">
    </div>
    <div class="relative sm:w-44" x-data="{ open: false, val: '{{ request('status', '') }}' }" @click.away="open = false">
        <button type="button" @click="open = !open"
                class="w-full flex items-center justify-between gap-2 px-3.5 py-2 text-sm rounded-xl border bd-default glass-card text-left">
            <span class="txt-primary" x-text="val === 'aktif' ? 'Aktif' : (val === 'nonaktif' ? 'Nonaktif' : 'Semua Status')"></span>
            <svg class="w-4 h-4 txt-muted transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <input type="hidden" name="status" :value="val">
        <div x-show="open" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg overflow-hidden">
            <button type="button" @click="val = ''; open = false" class="w-full px-4 py-2 text-sm text-left hover:bg-emerald-500/10 txt-primary">Semua Status</button>
            <button type="button" @click="val = 'aktif'; open = false" class="w-full px-4 py-2 text-sm text-left hover:bg-emerald-500/10 txt-primary">Aktif</button>
            <button type="button" @click="val = 'nonaktif'; open = false" class="w-full px-4 py-2 text-sm text-left hover:bg-emerald-500/10 txt-primary">Nonaktif</button>
        </div>
    </div>
    <button type="submit" class="btn-primary !py-2 !px-5 text-sm">Filter</button>
</form>

{{-- TABLE --}}
<div class="glass-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="text-xs font-bold uppercase tracking-widest" style="color: rgb(var(--text-muted)); border-bottom: 1px solid rgb(var(--border-soft));">
                    <th class="px-5 py-3">Gambar</th>
                    <th class="px-5 py-3">Nama Produk</th>
                    <th class="px-5 py-3">Jenis</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Harga</th>
                    <th class="px-5 py-3">Stok</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($produk as $p)
                    <tr class="transition hover:bg-emerald-500/[0.02]" style="border-bottom: 1px solid rgb(var(--border-soft));">
                        <td class="px-5 py-3.5">
                            @if ($p->gambar)
                                <img src="{{ $p->gambar_url }}" alt="{{ $p->nama_produk }}"
                                     class="w-12 h-12 rounded-xl object-cover" style="border: 1px solid rgb(var(--border-soft));">
                            @else
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center"
                                     style="background: rgb(var(--warning-soft)); border: 1px dashed rgb(var(--warning) / 0.5);">
                                    <svg class="w-5 h-5" style="color: rgb(var(--warning));" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-sm font-semibold txt-primary">{{ $p->nama_produk }}</p>
                            <p class="text-xs txt-secondary">{{ Str::limit($p->deskripsi, 48) }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($p->jenis === 'limbah')
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold" style="background: rgb(var(--warning-soft)); color: rgb(var(--warning));">Produk Limbah</span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold" style="background: rgb(var(--brand-soft)); color: rgb(var(--brand-strong));">Produk Tahu</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-sm txt-secondary">{{ $p->kategori->nama_kategori ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-sm font-semibold txt-primary tabular-nums">
                            Rp {{ number_format($p->harga, 0, ',', '.') }}
                            <span class="text-xs font-normal txt-muted">/ {{ $p->satuan ?: ($p->jenis === 'limbah' ? 'kg' : 'pcs') }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-sm tabular-nums">
                            <span class="font-semibold {{ $p->stok <= 10 ? 'text-red-500' : 'txt-secondary' }}">{{ $p->stok }}</span>
                            <span class="text-xs txt-muted">{{ $p->satuan ?: ($p->jenis === 'limbah' ? 'kg' : 'pcs') }}</span>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($p->status === 'aktif')
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background: rgb(var(--success-soft)); color: rgb(var(--success));">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background: rgb(var(--danger-soft)); color: rgb(var(--danger));">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                            <button type="button" onclick="openEditModal({{ $p->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition"
                                    style="background: rgb(var(--info-soft)); color: rgb(var(--info));">
                                Edit
                            </button>
                            <form action="{{ route('admin.produk.destroy', $p->id) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Yakin hapus produk {{ addslashes($p->nama_produk) }}?')">
                                @csrf @method('DELETE')
                                <button class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition"
                                        style="background: rgb(var(--danger-soft)); color: rgb(var(--danger));">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-6 py-10 text-center txt-muted">Belum ada produk yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $produk->links() }}</div>

{{-- MODAL CREATE --}}
<div id="createModal" class="fixed inset-0 z-[999] hidden items-center justify-center p-4"
     style="background-color: rgba(0, 0, 0, 0.65); backdrop-filter: blur(8px);">
    <div style="width: 100%; max-width: 720px; max-height: 92vh;"
         class="glass-card rounded-2xl overflow-hidden flex flex-col shadow-2xl">
        <div class="flex items-center justify-between px-6 py-4 text-white flex-shrink-0" style="background: var(--gradient-brand);">
            <div>
                <p class="text-xs opacity-80">Tambah Katalog Terpadu</p>
                <h3 class="text-base font-bold">Tambah Produk Baru</h3>
            </div>
            <button type="button" onclick="closeCreateModal()" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-white/20 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if (session('open_modal') === 'create' && $errors->any())
            <div class="mx-6 mt-4 px-4 py-3 rounded-xl text-sm"
                 style="background: rgb(var(--danger-soft) / 0.6); border: 1px solid rgb(var(--danger) / 0.3); color: rgb(var(--danger));">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.produk.store') }}" enctype="multipart/form-data"
              class="flex-1 overflow-y-auto" x-data="produkFormState('create')" x-init="init()">
            @csrf
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- JENIS PRODUK --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium txt-primary mb-1.5">Jenis Produk <span style="color: rgb(var(--danger));">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="setJenis('tahu')"
                                    class="px-4 py-2.5 rounded-xl border text-sm font-bold transition flex items-center justify-center gap-2"
                                    :class="jenis === 'tahu' ? 'border-emerald-500 bg-emerald-500/15 text-emerald-600' : 'bd-default txt-secondary'">
                                Produk Tahu
                            </button>
                            <button type="button" @click="setJenis('limbah')"
                                    class="px-4 py-2.5 rounded-xl border text-sm font-bold transition flex items-center justify-center gap-2"
                                    :class="jenis === 'limbah' ? 'border-amber-500 bg-amber-500/15 text-amber-600' : 'bd-default txt-secondary'">
                                Produk Limbah (Ampas)
                            </button>
                        </div>
                        <input type="hidden" name="jenis" :value="jenis">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium txt-primary mb-1">Nama Produk <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" name="nama_produk" value="{{ old('nama_produk') }}" required minlength="3" maxlength="150"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));"
                               placeholder="Contoh: Tahu Putih Premium / Ampas Tahu Kering">
                    </div>

                    <div class="relative" :class="kategoriOpen ? 'z-40' : 'z-10'" @click.away="kategoriOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Kategori <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="kategoriOpen = !kategoriOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary truncate" x-text="kategoriLabel"></span>
                            <svg class="w-4 h-4 txt-muted shrink-0" :class="kategoriOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="kategoriOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg max-h-52 overflow-y-auto">
                            <template x-for="k in filteredKategori()" :key="k.id">
                                <button type="button" @click="kategoriId = String(k.id); kategoriLabel = k.nama_kategori; kategoriOpen = false"
                                        class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary"
                                        x-text="k.nama_kategori"></button>
                            </template>
                        </div>
                        <input type="hidden" name="kategori_id" :value="kategoriId">
                    </div>

                    <div class="relative" :class="satuanOpen ? 'z-40' : 'z-10'" @click.away="satuanOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Satuan <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="satuanOpen = !satuanOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary truncate" x-text="satuan"></span>
                            <svg class="w-4 h-4 txt-muted shrink-0 transition-transform" :class="satuanOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="satuanOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg max-h-52 overflow-y-auto">
                            <template x-for="opt in availableSatuan()" :key="opt">
                                <button type="button" @click="satuan = opt; satuanOpen = false"
                                        class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 flex items-center justify-between"
                                        :class="satuan === opt ? 'font-bold bg-emerald-500/10 text-emerald-600' : 'txt-primary'">
                                    <span x-text="opt"></span>
                                    <span x-show="satuan === opt" class="text-xs">&#10003;</span>
                                </button>
                            </template>
                        </div>
                        <input type="hidden" name="satuan" :value="satuan">
                    </div>

                    <div>
                        <label class="block text-sm font-medium txt-primary mb-1">Harga (Rp) <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" inputmode="numeric" name="harga" value="{{ old('harga') }}" required
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));" placeholder="12500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium txt-primary mb-1">Stok <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" inputmode="numeric" name="stok" value="{{ old('stok') }}" required
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));" placeholder="100">
                    </div>

                    <div class="relative md:col-span-2" :class="statusOpen ? 'z-40' : 'z-10'" @click.away="statusOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Status <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="statusOpen = !statusOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary" x-text="statusValue === 'aktif' ? 'Aktif (Tampil di Katalog)' : 'Nonaktif (Disembunyikan)'"></span>
                            <svg class="w-4 h-4 txt-muted" :class="statusOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="statusOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg overflow-hidden">
                            <button type="button" @click="statusValue = 'aktif'; statusOpen = false" class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary">Aktif (Tampil di Katalog)</button>
                            <button type="button" @click="statusValue = 'nonaktif'; statusOpen = false" class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary">Nonaktif (Disembunyikan)</button>
                        </div>
                        <input type="hidden" name="status" :value="statusValue">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium txt-primary mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" maxlength="1000"
                              class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"
                              style="color: rgb(var(--text-primary));" placeholder="Deskripsi lengkap produk...">{{ old('deskripsi') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium txt-primary mb-1">Gambar Produk (JPG/PNG/WEBP maks 2MB)</label>
                    <input type="file" name="gambar" accept="image/jpeg,image/jpg,image/png,image/webp"
                           @change="previewImg($event)"
                           class="w-full text-xs txt-secondary file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-500/15 file:text-emerald-600">
                    <img x-show="previewUrl" x-cloak :src="previewUrl" class="mt-3 w-28 h-28 object-cover rounded-xl border bd-soft">
                </div>
            </div>

            <div class="px-6 py-4 flex justify-end gap-3" style="border-top: 1px solid rgb(var(--border-soft));">
                <button type="button" onclick="closeCreateModal()" class="px-4 py-2 rounded-xl text-sm font-semibold glass-card txt-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT --}}
<div id="editModal" class="fixed inset-0 z-[999] hidden items-center justify-center p-4"
     style="background-color: rgba(0, 0, 0, 0.65); backdrop-filter: blur(8px);">
    <div style="width: 100%; max-width: 720px; max-height: 92vh;"
         class="glass-card rounded-2xl overflow-hidden flex flex-col shadow-2xl">
        <div class="flex items-center justify-between px-6 py-4 text-white flex-shrink-0" style="background: var(--gradient-brand);">
            <div>
                <p class="text-xs opacity-80">Perbarui Data</p>
                <h3 class="text-base font-bold">Edit Produk</h3>
            </div>
            <button type="button" onclick="closeEditModal()" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-white/20 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if (session('open_modal') === 'edit' && $errors->any())
            <div class="mx-6 mt-4 px-4 py-3 rounded-xl text-sm"
                 style="background: rgb(var(--danger-soft) / 0.6); border: 1px solid rgb(var(--danger) / 0.3); color: rgb(var(--danger));">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form id="editForm" method="POST" action="" enctype="multipart/form-data"
              class="flex-1 overflow-y-auto" x-data="produkFormState('edit')" x-init="init()" @populate-edit.window="loadEdit($event.detail)">
            @csrf
            @method('PUT')
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium txt-primary mb-1.5">Jenis Produk <span style="color: rgb(var(--danger));">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="setJenis('tahu')"
                                    class="px-4 py-2.5 rounded-xl border text-sm font-bold transition"
                                    :class="jenis === 'tahu' ? 'border-emerald-500 bg-emerald-500/15 text-emerald-600' : 'bd-default txt-secondary'">
                                Produk Tahu
                            </button>
                            <button type="button" @click="setJenis('limbah')"
                                    class="px-4 py-2.5 rounded-xl border text-sm font-bold transition"
                                    :class="jenis === 'limbah' ? 'border-amber-500 bg-amber-500/15 text-amber-600' : 'bd-default txt-secondary'">
                                Produk Limbah (Ampas)
                            </button>
                        </div>
                        <input type="hidden" name="jenis" :value="jenis">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium txt-primary mb-1">Nama Produk <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" name="nama_produk" x-model="nama" required minlength="3" maxlength="150"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));">
                    </div>

                    <div class="relative" :class="kategoriOpen ? 'z-40' : 'z-10'" @click.away="kategoriOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Kategori <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="kategoriOpen = !kategoriOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary truncate" x-text="kategoriLabel"></span>
                            <svg class="w-4 h-4 txt-muted shrink-0" :class="kategoriOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="kategoriOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg max-h-52 overflow-y-auto">
                            <template x-for="k in filteredKategori()" :key="k.id">
                                <button type="button" @click="kategoriId = String(k.id); kategoriLabel = k.nama_kategori; kategoriOpen = false"
                                        class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary"
                                        x-text="k.nama_kategori"></button>
                            </template>
                        </div>
                        <input type="hidden" name="kategori_id" :value="kategoriId">
                    </div>

                    <div class="relative" :class="satuanOpen ? 'z-40' : 'z-10'" @click.away="satuanOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Satuan <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="satuanOpen = !satuanOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary truncate" x-text="satuan"></span>
                            <svg class="w-4 h-4 txt-muted shrink-0 transition-transform" :class="satuanOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="satuanOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg max-h-52 overflow-y-auto">
                            <template x-for="opt in availableSatuan()" :key="opt">
                                <button type="button" @click="satuan = opt; satuanOpen = false"
                                        class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 flex items-center justify-between"
                                        :class="satuan === opt ? 'font-bold bg-emerald-500/10 text-emerald-600' : 'txt-primary'">
                                    <span x-text="opt"></span>
                                    <span x-show="satuan === opt" class="text-xs">&#10003;</span>
                                </button>
                            </template>
                        </div>
                        <input type="hidden" name="satuan" :value="satuan">
                    </div>

                    <div>
                        <label class="block text-sm font-medium txt-primary mb-1">Harga (Rp) <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" inputmode="numeric" name="harga" x-model="harga" required
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));">
                    </div>

                    <div>
                        <label class="block text-sm font-medium txt-primary mb-1">Stok <span style="color: rgb(var(--danger));">*</span></label>
                        <input type="text" inputmode="numeric" name="stok" x-model="stok" required
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500"
                               style="color: rgb(var(--text-primary));">
                    </div>

                    <div class="relative md:col-span-2" :class="statusOpen ? 'z-40' : 'z-10'" @click.away="statusOpen = false">
                        <label class="block text-sm font-medium txt-primary mb-1">Status <span style="color: rgb(var(--danger));">*</span></label>
                        <button type="button" @click="statusOpen = !statusOpen"
                                class="w-full flex items-center justify-between gap-2 px-4 py-2.5 text-sm rounded-xl border bd-default glass-card text-left">
                            <span class="txt-primary" x-text="statusValue === 'aktif' ? 'Aktif (Tampil di Katalog)' : 'Nonaktif (Disembunyikan)'"></span>
                            <svg class="w-4 h-4 txt-muted" :class="statusOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="statusOpen" x-cloak class="absolute top-full left-0 right-0 z-30 mt-2 glass-card rounded-xl border bd-soft shadow-lg overflow-hidden">
                            <button type="button" @click="statusValue = 'aktif'; statusOpen = false" class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary">Aktif (Tampil di Katalog)</button>
                            <button type="button" @click="statusValue = 'nonaktif'; statusOpen = false" class="w-full px-4 py-2.5 text-sm text-left hover:bg-emerald-500/10 txt-primary">Nonaktif (Disembunyikan)</button>
                        </div>
                        <input type="hidden" name="status" :value="statusValue">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium txt-primary mb-1">Deskripsi</label>
                    <textarea name="deskripsi" x-model="deskripsi" rows="3" maxlength="1000"
                              class="w-full px-4 py-2.5 rounded-xl border bd-default glass-input focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none"
                              style="color: rgb(var(--text-primary));"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium txt-primary mb-1">Gambar Produk</label>
                    <input type="file" name="gambar" accept="image/jpeg,image/jpg,image/png,image/webp"
                           @change="previewImg($event)"
                           class="w-full text-xs txt-secondary file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-500/15 file:text-emerald-600">
                    <input type="hidden" name="hapus_gambar" :value="hapusGambar ? '1' : '0'">
                    <div x-show="previewUrl && !hapusGambar" x-cloak class="mt-3 flex items-center gap-3">
                        <img :src="previewUrl" class="w-24 h-24 object-cover rounded-xl border bd-soft">
                        <button type="button" @click="hapusGambar = true; previewUrl = null"
                                class="text-xs font-bold text-red-500 hover:underline">Hapus Gambar</button>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 flex justify-end gap-3" style="border-top: 1px solid rgb(var(--border-soft));">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl text-sm font-semibold glass-card txt-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const ALL_PRODUK = @json($produkJson);
const ALL_KATEGORI = @json($kategoriJson);
const UPDATE_BASE_URL = '{{ url('/admin/produk') }}';

const SATUAN_OPTIONS = {
    tahu: ['pcs', 'bungkus', 'pak', 'kotak', 'porsi', 'kg'],
    limbah: ['kg', 'gram', 'ikat', 'karung', 'karung kecil', 'liter'],
};

function produkFormState(mode) {
    return {
        mode,
        jenis: '{{ old('jenis', $jenis ?: 'tahu') }}',
        nama: '',
        kategoriId: '{{ old('kategori_id', '') }}',
        kategoriLabel: '-- Pilih Kategori --',
        kategoriOpen: false,
        satuan: '{{ old('satuan', ($jenis === 'limbah' ? 'kg' : 'pcs')) }}',
        satuanOpen: false,
        harga: '',
        stok: '',
        deskripsi: '',
        statusValue: '{{ old('status', 'aktif') }}',
        statusOpen: false,
        previewUrl: null,
        hapusGambar: false,

        init() {
            if (this.mode === 'create') {
                this.syncKategoriLabel();
            }
        },

        filteredKategori() {
            return ALL_KATEGORI.filter(k => k.jenis === this.jenis);
        },

        availableSatuan() {
            const base = SATUAN_OPTIONS[this.jenis] || SATUAN_OPTIONS.tahu;
            if (this.satuan && !base.includes(this.satuan)) {
                return [this.satuan, ...base];
            }
            return base;
        },

        setJenis(newJenis) {
            if (this.jenis === newJenis) return;
            this.jenis = newJenis;
            const list = SATUAN_OPTIONS[newJenis] || SATUAN_OPTIONS.tahu;
            if (!list.includes(this.satuan)) {
                this.satuan = newJenis === 'limbah' ? 'kg' : 'pcs';
            }
            const valid = this.filteredKategori();
            if (!valid.some(k => String(k.id) === String(this.kategoriId))) {
                this.kategoriId = valid.length ? String(valid[0].id) : '';
                this.kategoriLabel = valid.length ? valid[0].nama_kategori : '-- Pilih Kategori --';
            }
        },

        syncKategoriLabel() {
            const valid = this.filteredKategori();
            const found = valid.find(k => String(k.id) === String(this.kategoriId));
            if (found) {
                this.kategoriLabel = found.nama_kategori;
            } else if (valid.length) {
                this.kategoriId = String(valid[0].id);
                this.kategoriLabel = valid[0].nama_kategori;
            } else {
                this.kategoriId = '';
                this.kategoriLabel = '-- Pilih Kategori --';
            }
        },

        loadEdit(p) {
            this.jenis = p.jenis || 'tahu';
            this.nama = p.nama_produk || '';
            this.kategoriId = p.kategori_id ? String(p.kategori_id) : '';
            this.satuan = p.satuan || (this.jenis === 'limbah' ? 'kg' : 'pcs');
            this.harga = String(p.harga ?? '');
            this.stok = String(p.stok ?? '');
            this.deskripsi = p.deskripsi || '';
            this.statusValue = p.status || 'aktif';
            this.previewUrl = p.gambar || null;
            this.hapusGambar = false;
            this.syncKategoriLabel();
        },

        previewImg(e) {
            const file = e.target.files[0];
            if (file) {
                this.hapusGambar = false;
                this.previewUrl = URL.createObjectURL(file);
            }
        }
    };
}

function openCreateModal() {
    document.getElementById('createModal').classList.remove('hidden');
    document.getElementById('createModal').classList.add('flex');
    document.body.classList.add('modal-active');
}

function closeCreateModal() {
    document.getElementById('createModal').classList.add('hidden');
    document.getElementById('createModal').classList.remove('flex');
    document.body.classList.remove('modal-active');
}

function openEditModal(id) {
    const item = ALL_PRODUK.find(p => p.id === id);
    if (!item) return;
    document.getElementById('editForm').action = `${UPDATE_BASE_URL}/${id}`;
    window.dispatchEvent(new CustomEvent('populate-edit', { detail: item }));
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
    document.body.classList.add('modal-active');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
    document.body.classList.remove('modal-active');
}

@if (session('open_modal') === 'create')
    document.addEventListener('DOMContentLoaded', () => openCreateModal());
@elseif (session('open_modal') === 'edit' && session('edit_id'))
    document.addEventListener('DOMContentLoaded', () => openEditModal({{ (int) session('edit_id') }}));
@endif
</script>
@endpush
