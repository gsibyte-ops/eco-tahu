<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $pesanan->invoice_number }} — EcoTahu</title>
    <style>
        @page { margin: 28px 32px; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .header-bar {
            background-color: #047857;
            color: #ffffff;
            padding: 18px 22px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand-title { font-size: 20px; font-weight: bold; letter-spacing: 0.5px; margin: 0; }
        .brand-sub { font-size: 10px; color: #d1fae5; margin-top: 3px; }
        .inv-title { font-size: 18px; font-weight: bold; text-align: right; letter-spacing: 1px; }
        .inv-no { font-size: 11px; color: #d1fae5; text-align: right; margin-top: 2px; }

        .stamp {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-top: 6px;
        }
        .stamp-lunas { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .stamp-pending { background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .stamp-batal { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .stamp-refund { background-color: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }

        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-box {
            vertical-align: top;
            width: 50%;
            padding: 12px 14px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .section-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 5px;
        }
        .strong { font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 10px; }

        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .items-table th {
            background-color: #ecfdf5;
            color: #065f46;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 9px 10px;
            border-bottom: 2px solid #10b981;
            text-align: left;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .badge-tahu {
            display: inline-block;
            background-color: #d1fae5;
            color: #065f46;
            font-size: 8.5px;
            font-weight: bold;
            padding: 1px 6px;
            border-radius: 3px;
        }
        .badge-limbah {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            font-size: 8.5px;
            font-weight: bold;
            padding: 1px 6px;
            border-radius: 3px;
        }

        .summary-wrap { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .payment-note {
            vertical-align: top;
            width: 52%;
            padding-right: 16px;
        }
        .note-card {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            padding: 11px 13px;
            font-size: 10px;
            color: #0c4a6e;
        }
        .totals-cell { vertical-align: top; width: 48%; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 5px 8px; }
        .totals-table .row-total td {
            border-top: 2px solid #047857;
            background-color: #ecfdf5;
            font-size: 13px;
            font-weight: bold;
            color: #065f46;
            padding: 9px 8px;
        }
        .kode-unik-row td { color: #0369a1; font-weight: bold; }
        .diskon-row td { color: #047857; font-weight: bold; }

        .footer-box {
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            font-size: 9.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $isCancelled = $pesanan->order_status === 'dibatalkan';
        $isRefunded  = $pesanan->payment_status === 'refunded';
        $isPaid      = $pesanan->payment_status === 'paid' && !$isCancelled;

        if ($isRefunded) {
            $stampClass = 'stamp-refund';
            $stampText  = 'DANA DIKEMBALIKAN (REFUND)';
        } elseif ($isCancelled) {
            $stampClass = 'stamp-batal';
            $stampText  = 'DIBATALKAN';
        } elseif ($isPaid) {
            $stampClass = 'stamp-lunas';
            $stampText  = 'LUNAS / TERVERIFIKASI';
        } else {
            $stampClass = 'stamp-pending';
            $stampText  = 'MENUNGGU PEMBAYARAN';
        }
    @endphp

    <div class="header-bar">
        <table class="header-table">
            <tr>
                <td style="vertical-align: top;">
                    <div class="brand-title">{{ $toko['nama'] }}</div>
                    <div class="brand-sub">{{ $toko['alamat'] }}</div>
                    <div class="brand-sub">Telp/WA: {{ $toko['telepon'] }} · Email: {{ $toko['email'] }}</div>
                </td>
                <td style="vertical-align: top; text-align: right;">
                    <div class="inv-title">INVOICE</div>
                    <div class="inv-no">{{ $pesanan->invoice_number }}</div>
                    <div class="inv-no">Order #{{ $pesanan->kode_pesanan }}</div>
                    <div style="text-align: right;">
                        <span class="stamp {{ $stampClass }}">{{ $stampText }}</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-box" style="border-right: none;">
                <div class="section-label">Ditagihkan Kepada</div>
                <div class="strong">{{ $pesanan->user->username ?? 'Pelanggan' }}</div>
                <div class="muted">{{ $pesanan->user->email ?? '-' }}</div>
                <div class="muted">Telp: {{ $pesanan->no_telepon_penerima ?: ($pesanan->user->no_telepon ?? '-') }}</div>
                <div style="margin-top: 6px; font-size: 10px; color: #334155;">
                    <span class="strong">Alamat:</span> {{ $pesanan->alamat_pengiriman }}
                </div>
            </td>
            <td class="info-box">
                <div class="section-label">Informasi Transaksi</div>
                <table style="width: 100%; border-collapse: collapse; font-size: 10px;">
                    <tr>
                        <td class="muted" style="padding: 2px 0;">Tanggal Transaksi</td>
                        <td class="strong text-right" style="padding: 2px 0;">{{ $pesanan->tanggal_order?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <td class="muted" style="padding: 2px 0;">Metode Pembayaran</td>
                        <td class="strong text-right" style="padding: 2px 0;">
                            {{ $pesanan->payment_method }}@if($pesanan->bank_tujuan) ({{ $pesanan->bank_tujuan }})@endif
                        </td>
                    </tr>
                    @if ($pesanan->va_number)
                    <tr>
                        <td class="muted" style="padding: 2px 0;">Nomor VA / Tujuan</td>
                        <td class="strong text-right" style="padding: 2px 0;">{{ $pesanan->va_number }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="muted" style="padding: 2px 0;">Pengiriman</td>
                        <td class="strong text-right" style="padding: 2px 0;">
                            {{ $pesanan->delivery_label }}@if($pesanan->jarak_km > 0) ({{ number_format($pesanan->jarak_km, 2) }} km)@endif
                        </td>
                    </tr>
                    <tr>
                        <td class="muted" style="padding: 2px 0;">Status Pesanan</td>
                        <td class="strong text-right" style="padding: 2px 0;">{{ ucfirst($pesanan->order_status) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 48%;">Produk</th>
                <th style="width: 16%;" class="text-right">Harga Satuan</th>
                <th style="width: 10%;" class="text-center">Qty</th>
                <th style="width: 20%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pesanan->detail as $idx => $d)
                @php $isLimbah = ($d->jenis_produk ?? 'tahu') === 'limbah'; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <div class="strong">{{ $d->nama_item }}</div>
                        <span class="{{ $isLimbah ? 'badge-limbah' : 'badge-tahu' }}">
                            {{ $isLimbah ? 'Produk Limbah' : 'Olahan Tahu' }}
                        </span>
                    </td>
                    <td class="text-right">Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $d->jumlah }}</td>
                    <td class="text-right strong">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-wrap">
        <tr>
            <td class="payment-note">
                <div class="note-card">
                    <div class="strong" style="margin-bottom: 4px; color: #0369a1;">Catatan Pembayaran &amp; Verifikasi</div>
                    @if ($pesanan->payment_method === 'Transfer' && ($pesanan->kode_unik ?? 0) > 0)
                        <p style="margin: 0 0 5px 0;">
                            Transaksi Transfer ini menggunakan <strong>Kode Unik Verifikasi (+Rp {{ number_format($pesanan->kode_unik, 0, ',', '.') }})</strong> untuk memastikan pencocokan mutasi bank berlangsung cepat dan akurat.
                        </p>
                    @elseif ($pesanan->payment_method === 'COD')
                        <p style="margin: 0 0 5px 0;">
                            Pembayaran dilakukan secara tunai (<strong>COD</strong>) saat pesanan {{ $pesanan->delivery_type === 'pickup' ? 'diambil di lokasi toko EcoTahu' : 'diterima dari kurir' }}.
                        </p>
                    @endif
                    @if ($pesanan->catatan)
                        <p style="margin: 4px 0 0 0;"><strong>Catatan Pembeli:</strong> {{ $pesanan->catatan }}</p>
                    @endif
                    @if ($pesanan->pembayaran && $pesanan->pembayaran->tanggal_bayar)
                        <p style="margin: 4px 0 0 0;"><strong>Terverifikasi pada:</strong> {{ \Carbon\Carbon::parse($pesanan->pembayaran->tanggal_bayar)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                    @endif
                </div>
            </td>
            <td class="totals-cell">
                <table class="totals-table">
                    <tr>
                        <td class="muted">Subtotal Produk</td>
                        <td class="text-right strong">Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if (($pesanan->diskon ?? 0) > 0)
                    <tr class="diskon-row">
                        <td>Diskon Order Pertama</td>
                        <td class="text-right">-Rp {{ number_format($pesanan->diskon, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="muted">Ongkos Kirim</td>
                        <td class="text-right strong">Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</td>
                    </tr>
                    @if (($pesanan->kode_unik ?? 0) > 0)
                    <tr class="kode-unik-row">
                        <td>Kode Unik Verifikasi</td>
                        <td class="text-right">+Rp {{ number_format($pesanan->kode_unik, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr class="row-total">
                        <td>TOTAL {{ $pesanan->payment_method === 'Transfer' ? 'TRANSFER' : 'BAYAR' }}</td>
                        <td class="text-right">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer-box">
        Invoice ini diterbitkan secara elektronik oleh sistem <strong>{{ $toko['nama'] }}</strong> ({{ $toko['website'] }}) dan sah sebagai bukti transaksi resmi tanpa tanda tangan basah.<br>
        Dicetak pada {{ now()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB · Mendukung SDG 12: Responsible Consumption and Production.
    </div>
</body>
</html>
