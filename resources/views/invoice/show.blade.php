<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $pesanan->invoice_number }} — EcoTahu</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #f1f5f9; color: #0f172a; }
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .invoice-paper { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; border-radius: 0 !important; }
        }
    </style>
</head>
<body class="min-h-screen py-6 sm:py-10 px-4">
    @php
        $isCancelled = $pesanan->order_status === 'dibatalkan';
        $isRefunded  = $pesanan->payment_status === 'refunded';
        $isPaid      = $pesanan->payment_status === 'paid' && !$isCancelled;

        if ($isRefunded) {
            $stampBg = 'bg-slate-200 text-slate-700 border-slate-300';
            $stampText = 'REFUNDED';
        } elseif ($isCancelled) {
            $stampBg = 'bg-red-100 text-red-700 border-red-300';
            $stampText = 'DIBATALKAN';
        } elseif ($isPaid) {
            $stampBg = 'bg-emerald-100 text-emerald-800 border-emerald-300';
            $stampText = 'LUNAS';
        } else {
            $stampBg = 'bg-amber-100 text-amber-800 border-amber-300';
            $stampText = 'MENUNGGU BAYAR';
        }
    @endphp

    {{-- TOOLBAR AKSI (TIDAK IKUT TERCETAK) --}}
    <div class="no-print max-w-3xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $backUrl }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali
        </a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak
            </button>
            <a href="{{ $pdfUrl }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 shadow-md transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh PDF Resmi
            </a>
        </div>
    </div>

    {{-- KERTAS INVOICE --}}
    <div class="invoice-paper max-w-3xl mx-auto bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        {{-- HEADER --}}
        <div class="bg-gradient-to-r from-emerald-700 to-teal-600 text-white px-6 sm:px-8 py-6 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">{{ $toko['nama'] }}</h1>
                <p class="text-xs text-emerald-100 mt-1">{{ $toko['alamat'] }}</p>
                <p class="text-xs text-emerald-100">Telp/WA: {{ $toko['telepon'] }} · {{ $toko['email'] }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs uppercase tracking-widest text-emerald-200 font-bold">Invoice Transaksi</p>
                <p class="text-lg font-extrabold tabular-nums mt-0.5">{{ $pesanan->invoice_number }}</p>
                <p class="text-xs text-emerald-100 tabular-nums">Order #{{ $pesanan->kode_pesanan }}</p>
                <span class="inline-block mt-2 px-3 py-1 rounded-lg border text-[11px] font-extrabold tracking-wider {{ $stampBg }}">
                    {{ $stampText }}
                </span>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            {{-- INFO PELANGGAN & TRANSAKSI --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Ditagihkan Kepada</p>
                    <p class="font-bold text-slate-900">{{ $pesanan->user->username ?? 'Pelanggan' }}</p>
                    <p class="text-xs text-slate-500">{{ $pesanan->user->email ?? '-' }}</p>
                    <p class="text-xs text-slate-500">Telp: {{ $pesanan->no_telepon_penerima ?: ($pesanan->user->no_telepon ?? '-') }}</p>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                        <span class="font-semibold text-slate-800">Alamat:</span> {{ $pesanan->alamat_pengiriman }}
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5 text-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Detail Transaksi</p>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tanggal</span>
                        <span class="font-semibold text-slate-800 tabular-nums">{{ $pesanan->tanggal_order?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Metode Bayar</span>
                        <span class="font-semibold text-slate-800">{{ $pesanan->payment_method }}@if($pesanan->bank_tujuan) ({{ $pesanan->bank_tujuan }})@endif</span>
                    </div>
                    @if ($pesanan->va_number)
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">No. VA / Tujuan</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $pesanan->va_number }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Pengiriman</span>
                        <span class="font-semibold text-slate-800">{{ $pesanan->delivery_label }}@if($pesanan->jarak_km > 0) ({{ number_format($pesanan->jarak_km, 2) }} km)@endif</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status Pesanan</span>
                        <span class="font-bold text-slate-900">{{ ucfirst($pesanan->order_status) }}</span>
                    </div>
                </div>
            </div>

            {{-- TABEL ITEM --}}
            <div class="rounded-2xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-emerald-50 text-emerald-900 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-10">No</th>
                                <th class="px-4 py-3 text-left">Produk</th>
                                <th class="px-4 py-3 text-right">Harga</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pesanan->detail as $idx => $d)
                                @php $isLimbah = ($d->jenis_produk ?? 'tahu') === 'limbah'; @endphp
                                <tr>
                                    <td class="px-4 py-3 text-center text-slate-500 tabular-nums">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $d->nama_item }}</p>
                                        <span class="inline-block mt-0.5 text-[10px] font-bold px-2 py-0.5 rounded {{ $isLimbah ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $isLimbah ? 'Produk Limbah' : 'Produk Tahu' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-slate-600 tabular-nums">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-slate-800 tabular-nums">{{ $d->jumlah }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-slate-900 tabular-nums">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RINGKASAN PEMBAYARAN --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-start">
                <div class="rounded-2xl bg-sky-50 border border-sky-200 p-4 text-xs text-sky-900 space-y-1.5">
                    <p class="font-bold text-sky-800">Catatan Verifikasi Pembayaran</p>
                    @if ($pesanan->payment_method === 'Transfer' && ($pesanan->kode_unik ?? 0) > 0)
                        <p class="leading-relaxed">
                            Nominal transfer sudah mencakup <strong>Kode Unik Verifikasi (+Rp {{ number_format($pesanan->kode_unik, 0, ',', '.') }})</strong> sehingga sistem &amp; admin dapat mencocokkan mutasi bank secara cepat dan bebas salah orang.
                        </p>
                    @elseif ($pesanan->payment_method === 'COD')
                        <p class="leading-relaxed">
                            Metode <strong>COD (Bayar di Tempat)</strong> — bayar tunai sesuai total tertera saat barang {{ $pesanan->delivery_type === 'pickup' ? 'diambil di toko' : 'diterima dari kurir' }}.
                        </p>
                    @endif
                    @if ($pesanan->catatan)
                        <p class="pt-1 border-t border-sky-200/80"><strong>Catatan Pembeli:</strong> {{ $pesanan->catatan }}</p>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 overflow-hidden text-sm">
                    <div class="p-4 space-y-2">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal Produk</span>
                            <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if (($pesanan->diskon ?? 0) > 0)
                            <div class="flex justify-between text-emerald-700 font-medium">
                                <span>Diskon Order Pertama</span>
                                <span class="font-bold tabular-nums">-Rp {{ number_format($pesanan->diskon, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-slate-600">
                            <span>Ongkos Kirim</span>
                            <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</span>
                        </div>
                        @if (($pesanan->kode_unik ?? 0) > 0)
                            <div class="flex justify-between text-sky-700 font-semibold">
                                <span>Kode Unik Verifikasi</span>
                                <span class="font-bold tabular-nums">+Rp {{ number_format($pesanan->kode_unik, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="px-4 py-3.5 bg-emerald-50 border-t-2 border-emerald-600 flex justify-between items-center">
                        <span class="font-extrabold text-emerald-950">Total {{ $pesanan->payment_method === 'Transfer' ? 'Transfer' : 'Bayar' }}</span>
                        <span class="text-xl font-extrabold text-emerald-700 tabular-nums">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-dashed border-slate-200 text-center text-[11px] text-slate-400">
                Invoice elektronik resmi diterbitkan oleh <strong class="text-slate-600">{{ $toko['nama'] }}</strong> · Sah tanpa tanda tangan basah.
            </div>
        </div>
    </div>
</body>
</html>
