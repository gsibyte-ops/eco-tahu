@extends('layouts.user')
@section('title', $produk->nama_produk)

@section('content')
@php $isLimbah = $produk->jenis === 'limbah'; @endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <nav class="glass-card inline-flex items-center px-4 py-2 mb-6 text-sm" style="color: rgb(var(--text-secondary));">
        <a href="{{ route('home') }}" class="{{ $isLimbah ? 'hover:text-amber-500' : 'hover:text-emerald-500' }} transition">Beranda</a>
        <span class="mx-2" style="color: rgb(var({{ $isLimbah ? '--accent' : '--brand' }}));">/</span>
        <a href="{{ route('user.produk.index', ['jenis' => $produk->jenis]) }}" class="{{ $isLimbah ? 'hover:text-amber-500' : 'hover:text-emerald-500' }} transition">{{ $produk->jenis_label }}</a>
        <span class="mx-2" style="color: rgb(var({{ $isLimbah ? '--accent' : '--brand' }}));">/</span>
        <span class="font-medium" style="color: rgb(var(--text-primary));">{{ Str::limit($produk->nama_produk, 40) }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 mb-16">
        <div>
            <div class="glass-card rounded-3xl overflow-hidden aspect-square p-3">
                @if ($produk->gambar)
                    <img src="{{ asset('storage/' . $produk->gambar) }}" alt="{{ $produk->nama_produk }}"
                         class="w-full h-full object-cover rounded-2xl">
                @else
                    <div class="w-full h-full flex items-center justify-center" style="color: rgb(var(--text-muted));"><x-icon :name="$isLimbah ? 'recycle' : 'cube'" class="w-24 h-24 opacity-40" /></div>
                @endif
            </div>
        </div>

        <div class="glass-card p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                      style="{{ $isLimbah ? 'background: rgb(var(--warning-soft)); color: rgb(var(--warning));' : 'background: rgb(var(--brand-soft)); color: rgb(var(--brand-strong));' }}">
                    {{ $produk->jenis_label }}
                </span>
                <span class="{{ $isLimbah ? 'pill-accent' : 'pill' }}">{{ $produk->kategori->nama_kategori ?? '-' }}</span>
            </div>

            <h1 class="text-3xl lg:text-4xl font-extrabold tracking-tight mt-4 mb-3" style="color: rgb(var(--text-primary));">{{ $produk->nama_produk }}</h1>

            @php
                $avgRating = $produk->averageRating();
                $totalReview = $produk->reviewCount();
            @endphp

            <div class="flex items-center gap-4 mb-5">
                <div class="flex items-center gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 {{ $i <= round($avgRating) ? 'text-amber-400 fill-current' : 'fill-current' }}"
                             style="{{ $i > round($avgRating) ? 'color: rgb(var(--text-faint));' : '' }}"
                             viewBox="0 0 20 20"><path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/></svg>
                    @endfor
                    <span class="text-sm ml-1 tabular-nums" style="color: rgb(var(--text-secondary));">
                        @if ($totalReview > 0) ({{ number_format($avgRating, 1) }} · {{ $totalReview }} ulasan)
                        @else (Belum ada ulasan) @endif
                    </span>
                </div>
                <span style="color: rgb(var(--text-faint));">|</span>
                <span class="text-sm" style="color: rgb(var(--text-secondary));">Stok: <span class="font-semibold tabular-nums" style="color: rgb(var(--text-primary));">{{ $produk->stok }} {{ $produk->satuan ?: ($isLimbah ? 'kg' : 'pcs') }}</span></span>
            </div>

            <p class="text-4xl price {{ $isLimbah ? 'text-gradient-accent' : 'text-gradient-green' }} mb-6">
                Rp {{ number_format($produk->harga, 0, ',', '.') }}
                <span class="text-base font-medium" style="color: rgb(var(--text-muted)); -webkit-text-fill-color: rgb(var(--text-muted));">/ {{ $produk->satuan ?: ($isLimbah ? 'kg' : 'pcs') }}</span>
            </p>

            <div class="mb-6">
                <h3 class="font-semibold mb-2" style="color: rgb(var(--text-primary));">Deskripsi Produk</h3>
                <p class="leading-relaxed" style="color: rgb(var(--text-secondary));">{{ $produk->deskripsi ?? ($isLimbah ? 'Produk limbah ampas tahu bernilai tinggi, ramah lingkungan, dan ekonomis.' : 'Tahu premium berkualitas tinggi, dibuat dari kedelai pilihan.') }}</p>
            </div>

            {{-- FIX: Cek Login untuk Tombol Keranjang --}}
            @auth
                <div class="flex flex-wrap gap-3 mb-6"
                     x-data="{
                        maxStok: {{ (int) $produk->stok }},
                        qty: {{ $produk->stok > 0 ? 1 : 0 }},
                        rawQty: '{{ $produk->stok > 0 ? 1 : 0 }}',
                        syncQty() {
                            if (this.maxStok <= 0) {
                                this.qty = 0;
                                this.rawQty = '0';
                                return 0;
                            }
                            const parsed = parseInt(this.rawQty, 10);
                            const clamped = isNaN(parsed) || parsed < 1 ? 1 : Math.min(parsed, this.maxStok);
                            this.qty = clamped;
                            this.rawQty = String(clamped);
                            return clamped;
                        },
                        stepQty(delta) {
                            const base = this.syncQty();
                            if (this.maxStok <= 0) return;
                            const next = Math.max(1, Math.min(base + delta, this.maxStok));
                            this.qty = next;
                            this.rawQty = String(next);
                        }
                     }">
                    <div class="glass-input flex items-center px-1">
                        <button type="button"
                                @click="stepQty(-1)"
                                :disabled="maxStok <= 0"
                                class="w-10 h-10 flex items-center justify-center text-lg font-bold disabled:opacity-40"
                                style="color: rgb(var(--text-secondary));">−</button>
                        <input type="text"
                               inputmode="numeric"
                               x-model="rawQty"
                               :disabled="maxStok <= 0"
                               @input="const d = $event.target.value.replace(/[^0-9]/g, ''); if (d === '') { rawQty = ''; } else { const n = Math.min(parseInt(d, 10), Math.max(1, maxStok)); rawQty = String(n); qty = Math.max(1, n); }"
                               @blur="syncQty()"
                               @keydown.enter.prevent="if (maxStok > 0) addToCartQty('produk', {{ $produk->id }}, syncQty())"
                               aria-label="Jumlah beli"
                               class="w-14 h-10 text-center font-semibold tabular-nums bg-transparent border-0 focus:outline-none focus:ring-0"
                               style="color: rgb(var(--text-primary));" />
                        <button type="button"
                                @click="stepQty(1)"
                                :disabled="maxStok <= 0"
                                class="w-10 h-10 flex items-center justify-center text-lg font-bold disabled:opacity-40"
                                style="color: rgb(var(--text-secondary));">+</button>
                    </div>

                    <button type="button"
                            @click="if (maxStok > 0) addToCartQty('{{ $isLimbah ? 'limbah' : 'produk' }}', {{ $produk->id }}, syncQty())"
                            :disabled="maxStok <= 0"
                            class="{{ $isLimbah ? 'glass-btn-amber' : 'btn-primary' }} flex-1 min-w-[200px] py-3 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>{{ $produk->stok > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}</span>
                    </button>
                </div>
            @else
                <div class="flex flex-wrap gap-3 mb-6">
                    <a href="{{ route('login') }}" class="{{ $isLimbah ? 'glass-btn-amber' : 'btn-primary' }} flex-1 min-w-[200px] py-3 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        Login untuk Membeli
                    </a>
                </div>
            @endauth

            <div class="grid grid-cols-3 gap-3 pt-6" style="border-top: 1px solid rgb(var(--border-soft));">
                <div class="glass rounded-xl p-3 text-center flex flex-col justify-center items-center">
                    <x-icon name="truck" class="w-6 h-6 mb-1.5" style="color: rgb(var({{ $isLimbah ? '--accent' : '--brand' }}));" />
                    <p class="text-[11px] font-semibold leading-tight" style="color: rgb(var(--text-secondary));">Ongkir mulai Rp 5.000</p>
                </div>
                <div class="glass rounded-xl p-3 text-center flex flex-col justify-center items-center">
                    <x-icon :name="$isLimbah ? 'recycle' : 'leaf'" class="w-6 h-6 mb-1.5" style="color: rgb(var({{ $isLimbah ? '--accent' : '--brand' }}));" />
                    <p class="text-[11px] font-semibold leading-tight" style="color: rgb(var(--text-secondary));">{{ $isLimbah ? 'Zero Waste' : '100% Organik' }}</p>
                </div>
                <div class="glass rounded-xl p-3 text-center flex flex-col justify-center items-center">
                    <x-icon name="check-circle" class="w-6 h-6 mb-1.5" style="color: rgb(var({{ $isLimbah ? '--accent' : '--brand' }}));" />
                    <p class="text-[11px] font-semibold leading-tight" style="color: rgb(var(--text-secondary));">Segar Setiap Hari</p>
                </div>
            </div>
        </div>
    </div>

    @include('user.partials.review-section', ['item' => $produk, 'itemType' => 'produk'])

    @if ($related->count() > 0)
    <section class="mt-16">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h2 class="text-2xl font-extrabold tracking-tight" style="color: rgb(var(--text-primary));">Produk Serupa</h2>
            <a href="{{ route('user.produk.index', ['jenis' => $produk->jenis]) }}" class="inline-flex items-center justify-center gap-2 text-xs sm:text-sm font-semibold shrink-0 transition py-2 px-4 sm:py-2.5 sm:px-5 rounded-full hover:opacity-90"
               style="{{ $isLimbah ? 'color: rgb(var(--accent)); background: rgb(var(--warning-soft));' : 'color: rgb(var(--brand)); background: rgb(var(--brand-soft));' }}">
                Lihat Semua
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            @foreach ($related as $r)
                @php $rAvg = $r->averageRating(); $rCnt = $r->reviewCount(); $rLimbah = $r->jenis === 'limbah'; @endphp
                <a href="{{ route('user.produk.show', $r->slug) }}" class="surface {{ $rLimbah ? 'limbah-card' : 'product-card' }} group overflow-hidden flex flex-col">
                    <div class="aspect-square overflow-hidden" style="background: rgb(var(--bg-secondary));">
                        @if ($r->gambar)
                            <img src="{{ asset('storage/' . $r->gambar) }}" alt="{{ $r->nama_produk }}"
                                 class="w-full h-full object-cover transition duration-500 group-hover:scale-110">
                        @else
                            <div class="w-full h-full flex items-center justify-center" style="color: rgb(var(--text-muted));"><x-icon :name="$rLimbah ? 'recycle' : 'cube'" class="w-12 h-12 opacity-40" /></div>
                        @endif
                    </div>
                    <div class="p-3 sm:p-4 flex flex-col flex-1">
                        <h3 class="font-semibold text-sm line-clamp-2 min-h-[40px] mb-1.5" style="color: rgb(var(--text-primary));">{{ $r->nama_produk }}</h3>
                        <div class="flex flex-wrap items-center gap-0.5 text-[11px] mb-2">
                            @for ($j = 1; $j <= 5; $j++)
                                <svg class="w-3.5 h-3.5 {{ $j <= round($rAvg) ? 'text-amber-400 fill-current' : 'fill-current' }}" style="{{ $j > round($rAvg) ? 'color: rgb(var(--text-faint))' : '' }}" viewBox="0 0 20 20"><path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/></svg>
                            @endfor
                            <span class="ml-1 tabular-nums" style="color: rgb(var(--text-muted));">
                                @if ($rCnt > 0) {{ number_format($rAvg, 1) }} ({{ $rCnt }}) @else Baru @endif
                            </span>
                        </div>
                        <p class="price text-sm mt-auto" @if($rLimbah) style="color: rgb(var(--accent));" @endif>Rp {{ number_format($r->harga, 0, ',', '.') }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function addToCartQty(type, id, qty) {
        fetch('{{ route('user.cart.add') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ type, id, qty: parseInt(qty) })
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                showToast(d.message || 'Ditambahkan ke keranjang!');
                if (d.cart_count !== undefined && typeof window.setCartBadge === 'function') {
                    window.setCartBadge(d.cart_count);
                }
            } else showToast(d.message || 'Gagal', 'error');
        })
        .catch(() => showToast('Error', 'error'));
    }

    function showToast(msg, type = 'success') {
        const bg = type === 'success'
            ? 'linear-gradient(135deg, rgba(16,185,129,0.95), rgba(5,150,105,0.95))'
            : 'linear-gradient(135deg, rgba(239,68,68,0.95), rgba(220,38,38,0.95))';
        const t = document.createElement('div');
        t.className = 'fixed top-20 right-4 z-50 text-white px-5 py-3 rounded-2xl shadow-2xl text-sm font-semibold';
        t.style.background = bg;
        t.style.backdropFilter = 'blur(12px)';
        t.style.transform = 'translateX(400px)';
        t.style.transition = 'all 0.3s cubic-bezier(0.4,0,0.2,1)';
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.style.transform = 'translateX(0)', 50);
        setTimeout(() => {
            t.style.transform = 'translateX(400px)';
            setTimeout(() => t.remove(), 300);
        }, 2500);
    }
</script>
@endpush