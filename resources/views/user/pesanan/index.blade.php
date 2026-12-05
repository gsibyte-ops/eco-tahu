@extends('layouts.user')
@section('title', 'Pesanan Saya')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <nav class="glass-card inline-flex items-center px-4 py-2 mb-6 text-sm" style="color: rgb(var(--text-secondary));">
        <a href="{{ route('home') }}" class="hover:text-emerald-500 transition">Beranda</a>
        <span class="mx-2" style="color: rgb(var(--brand));">/</span>
        <span class="font-medium" style="color: rgb(var(--text-primary));">Pesanan Saya</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-4xl font-extrabold tracking-tight" style="color: rgb(var(--text-primary));">Pesanan Saya</h1>
        <p class="mt-2" style="color: rgb(var(--text-secondary));">Pantau status pesanan Anda di sini.</p>
    </div>

    @if (session('success'))
        <div class="glass rounded-xl px-4 py-3 mb-4 text-sm" style="color: rgb(var(--success)); border: 1px solid rgb(var(--success) / 0.3); background: rgb(var(--success-soft));">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="glass rounded-xl px-4 py-3 mb-4 text-sm" style="color: rgb(var(--danger)); border: 1px solid rgb(var(--danger) / 0.3); background: rgb(var(--danger-soft));">{{ session('error') }}</div>
    @endif

    {{-- Filter Chips --}}
    <div class="flex flex-wrap gap-2 mb-6">
        @php
            $chips = [
                '' => ['label' => 'Semua', 'count' => $stats['all'], 'dotClass' => 'bg-gray-500'],
                'pending' => ['label' => 'Pending', 'count' => $stats['pending'], 'dotClass' => 'bg-amber-500'],
                'diproses' => ['label' => 'Diproses', 'count' => $stats['diproses'], 'dotClass' => 'bg-blue-500'],
                'dikirim' => ['label' => 'Dikirim', 'count' => $stats['dikirim'], 'dotClass' => 'bg-indigo-500'],
                'selesai' => ['label' => 'Selesai', 'count' => $stats['selesai'], 'dotClass' => 'bg-emerald-500'],
                'dibatalkan' => ['label' => 'Dibatalkan', 'count' => $stats['dibatalkan'], 'dotClass' => 'bg-red-500'],
            ];
        @endphp

        @foreach ($chips as $key => $c)
            @php $isActive = request('status', '') == $key; @endphp
            <a href="{{ route('user.pesanan.index', $key ? ['status' => $key] : []) }}"
               class="glass-input flex items-center gap-2 px-4 py-2 text-sm transition
                      {{ $isActive ? 'border-emerald-400/50 bg-emerald-500/10' : 'hover:bg-emerald-500/5' }}">
                <span class="w-2 h-2 rounded-full {{ $c['dotClass'] }}"></span>
                <span class="font-medium" style="color: rgb(var(--text-secondary));">{{ $c['label'] }}</span>
                <span class="font-bold tabular-nums" style="color: rgb(var(--text-primary));">{{ $c['count'] }}</span>
            </a>
        @endforeach
    </div>

    @if ($pesanan->count() > 0)
        <div class="space-y-4">
            @foreach ($pesanan as $p)
                @php
                    $statusStyle = [
                        'pending'    => 'background: rgb(var(--warning-soft)); color: rgb(var(--warning)); border-color: rgb(var(--warning) / 0.3);',
                        'diproses'   => 'background: rgb(var(--info-soft)); color: rgb(var(--info)); border-color: rgb(var(--info) / 0.3);',
                        'dikirim'    => 'background: rgb(var(--info-soft)); color: rgb(var(--info)); border-color: rgb(var(--info) / 0.3);',
                        'selesai'    => 'background: rgb(var(--success-soft)); color: rgb(var(--success)); border-color: rgb(var(--success) / 0.3);',
                        'dibatalkan' => 'background: rgb(var(--danger-soft)); color: rgb(var(--danger)); border-color: rgb(var(--danger) / 0.3);',
                    ][$p->order_status] ?? 'background: rgb(var(--bg-secondary)); color: rgb(var(--text-secondary)); border-color: rgb(var(--border));';

                    $bolehCancel = in_array($p->order_status, ['pending', 'diproses'])
                                && !($p->payment_method === 'Transfer' && $p->payment_status === 'pending');

                    $menungguVerifikasi = $p->payment_method === 'Transfer'
                                        && $p->payment_status === 'pending'
                                        && !in_array($p->order_status, ['dibatalkan', 'selesai']);

                    $isExpired = $p->expired_at && $p->expired_at->isPast()
                              && $p->payment_status === 'pending'
                              && $p->order_status === 'pending';

                    $cancelData = [
                        'kode' => $p->kode_pesanan,
                        'total' => (int) $p->total_harga,
                        'payment_method' => $p->payment_method,
                        'payment_status' => $p->payment_status,
                        'route' => route('user.pesanan.cancel', $p->kode_pesanan),
                    ];
                @endphp
                <div class="glass-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3" style="border-bottom: 1px solid rgb(var(--border-soft));">
                        <div class="flex items-center gap-4">
                            <div>
                                <p class="text-xs" style="color: rgb(var(--text-muted));">{{ $p->invoice_number }}</p>
                                <p class="font-bold tabular-nums" style="color: rgb(var(--text-primary));">#{{ $p->kode_pesanan }}</p>
                            </div>
                            <div class="hidden sm:block">
                                <p class="text-xs" style="color: rgb(var(--text-muted));">Tanggal</p>
                                <p class="font-medium text-sm tabular-nums" style="color: rgb(var(--text-secondary));">{{ $p->tanggal_order->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-lg text-xs font-bold border" style="{{ $statusStyle }}">{{ ucfirst($p->order_status) }}</span>
                    </div>

                    <div class="p-5">
                        <div class="flex flex-wrap gap-3 mb-4">
                            @foreach ($p->detail->take(3) as $d)
                                <div class="glass-input flex items-center gap-2 px-3 py-1.5 text-sm">
                                    <x-icon :name="($d->jenis_produk ?? 'tahu') === 'tahu' ? 'cube' : 'recycle'" class="w-3.5 h-3.5 shrink-0 opacity-70" />
                                    <span style="color: rgb(var(--text-primary));">{{ $d->nama_item }}</span>
                                    <span style="color: rgb(var(--text-muted));">×{{ $d->jumlah }}</span>
                                </div>
                            @endforeach
                            @if ($p->detail->count() > 3)
                                <span class="glass-input px-3 py-1.5 text-sm" style="color: rgb(var(--text-muted));">+{{ $p->detail->count() - 3 }} item lainnya</span>
                            @endif
                        </div>

                        @if ($p->order_status === 'dibatalkan')
                            <div class="glass rounded-xl p-3 mb-4 text-sm" style="border-color: rgb(var(--danger) / 0.3); background: rgb(var(--danger-soft));">
                                <p class="font-bold mb-1" style="color: rgb(var(--danger));">Pesanan Dibatalkan</p>
                                <p style="color: rgb(var(--danger));">Alasan: {{ $p->alasan_batal ?? $p->refund->alasan_batal ?? 'Tidak ada alasan yang dicatat.' }}</p>
                            </div>
                        @endif

                        @if ($isExpired)
                            <div class="glass rounded-xl p-3 mb-4 text-sm flex items-center gap-2" style="border-color: rgb(var(--danger) / 0.3); background: rgb(var(--danger-soft));">
                                <svg class="w-4 h-4 flex-shrink-0" style="color: rgb(var(--danger));" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span class="font-medium" style="color: rgb(var(--danger));">Waktu pembayaran sudah habis. Pesanan akan dibatalkan otomatis.</span>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-end justify-between gap-3 pt-4" style="border-top: 1px solid rgb(var(--border-soft));">
                            <div class="text-sm">
                                <p style="color: rgb(var(--text-secondary));">
                                    {{ $p->payment_method }}
                                    @if($p->bank_tujuan) · {{ $p->bank_tujuan }} @endif
                                    · {{ $p->jarak_km > 0 ? $p->jarak_km . ' km' : 'Ambil di Tempat' }}
                                </p>
                                <p class="font-bold text-lg mt-1" style="color: rgb(var(--text-primary));">
                                    Total: <span class="price text-gradient-green tabular-nums">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</span>
                                    @if (($p->kode_unik ?? 0) > 0)
                                        <span class="ml-1.5 inline-block text-[10px] font-bold px-2 py-0.5 rounded-md align-middle" style="background: rgb(var(--info-soft)); color: rgb(var(--info));">Kode Unik +{{ $p->kode_unik }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($p->order_status === 'selesai')
                                    <a href="{{ route('user.pesanan.show', $p->kode_pesanan) }}#ulasan"
                                       class="glass-btn px-4 py-2 inline-flex items-center gap-1.5" style="color: rgb(var(--accent)); border-color: rgb(var(--accent) / 0.3);">
                                        <x-icon name="star-solid" class="w-4 h-4 text-amber-400" /> Beri Ulasan
                                    </a>
                                @endif

                                @if ($bolehCancel)
                                    <button type="button"
                                            data-cancel="{{ json_encode($cancelData, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                            onclick="openCancelModal(JSON.parse(this.dataset.cancel))"
                                            class="glass-btn px-4 py-2" style="color: rgb(var(--danger)); border-color: rgb(var(--danger) / 0.3);">
                                        Batalkan
                                    </button>
                                @elseif ($menungguVerifikasi)
                                    <button type="button" disabled
                                            title="Harap tunggu admin memverifikasi pembayaran Anda terlebih dahulu."
                                            class="px-4 py-2 glass-input text-sm font-semibold cursor-not-allowed" style="color: rgb(var(--text-muted));">
                                        Batalkan
                                    </button>
                                @endif
                                <a href="{{ route('user.pesanan.invoice', $p->kode_pesanan) }}"
                                   class="glass-btn px-3.5 py-2 inline-flex items-center gap-1.5 text-xs font-semibold" style="color: rgb(var(--brand-strong)); border-color: rgb(var(--brand) / 0.3);">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Invoice
                                </a>
                                <a href="{{ route('user.pesanan.show', $p->kode_pesanan) }}"
                                   class="btn-primary !py-2 !px-4 !text-xs">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>

                        @if ($menungguVerifikasi)
                            <div class="mt-3 flex items-start gap-2 text-xs glass-amber rounded-lg p-2.5" style="color: rgb(var(--accent));">
                                <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Pembayaran Anda sedang menunggu verifikasi admin. Harap tunggu sebelum membatalkan pesanan.</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $pesanan->links() }}</div>
    @else
        <div class="glass-card p-16 text-center max-w-md mx-auto">
            <div class="w-20 h-20 mx-auto mb-5 rounded-2xl flex items-center justify-center" style="background: rgb(var(--brand-soft)); color: rgb(var(--brand));"><x-icon name="package" class="w-10 h-10" /></div>
            <h3 class="text-xl font-extrabold mb-2" style="color: rgb(var(--text-primary));">Belum Ada Pesanan</h3>
            <p class="text-sm mb-6" style="color: rgb(var(--text-secondary));">Yuk mulai belanja tahu & ampas tahu berkualitas!</p>
            <a href="{{ route('user.produk.index') }}" class="btn-primary inline-block">Mulai Belanja</a>
        </div>
    @endif
</div>

{{-- MODAL CANCEL --}}
<div id="cancelModal" class="fixed inset-0 z-[999] hidden items-center justify-center p-4" style="background-color: rgba(0, 0, 0, 0.6); backdrop-filter: blur(8px);">
    <div style="width: 100%; max-width: 460px; max-height: 90vh;" class="glass-card overflow-hidden shadow-2xl flex flex-col" onclick="event.stopPropagation()">
        <div class="px-5 py-4 text-white flex-shrink-0" style="background: var(--gradient-danger);">
            <h3 class="text-lg font-bold">Batalkan Pesanan?</h3>
            <p class="text-xs opacity-90 mt-0.5">Pesanan #<span id="cKode"></span></p>
        </div>
        <form id="cancelForm" method="POST" enctype="multipart/form-data" class="p-5 space-y-4 overflow-y-auto">
            @csrf
            <input type="hidden" name="batalkan_bukti" id="flagInput" value="0">

            <div class="glass-amber rounded-xl p-3 text-xs flex items-start gap-2" style="color: rgb(var(--accent));">
                <x-icon name="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0" />
                <span><strong>Setelah dibatalkan, pesanan tidak dapat dikembalikan ke status semula.</strong> Pastikan Anda yakin sebelum melanjutkan.</span>
            </div>

            <div id="refundInfo" class="hidden glass rounded-xl p-3 text-xs flex items-start gap-2" style="color: rgb(var(--info)); border-color: rgb(var(--info) / 0.3); background: rgb(var(--info-soft));">
                <x-icon name="banknotes" class="w-4 h-4 mt-0.5 shrink-0" />
                <span>Dana sebesar <strong class="tabular-nums">Rp <span id="cTotal"></span></strong> akan dikembalikan ke rekening Anda dalam 1x24 jam setelah diverifikasi admin.</span>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1" style="color: rgb(var(--text-primary));">Alasan Pembatalan <span style="color: rgb(var(--danger));">*</span></label>
                <textarea name="alasan_batal" required rows="3" minlength="10" maxlength="500"
                          class="glass-input w-full px-4 py-2.5 text-sm" style="color: rgb(var(--text-primary));"
                          placeholder="Contoh: Salah pesan produk, ingin ganti, dll (min 10 karakter)">{{ old('alasan_batal') }}</textarea>
            </div>

            <div id="buktiTransferWrap">
                <label class="block text-sm font-medium mb-1" style="color: rgb(var(--text-primary));">Bukti Transfer (Opsional)</label>
                <p class="text-xs mb-2" style="color: rgb(var(--text-secondary));">Kalau sudah transfer sebelumnya, upload bukti biar admin bisa proses refund lebih cepat.</p>

                <input type="file" id="cancelBuktiInput" name="bukti_transfer"
                       accept="image/jpeg,image/jpg,image/png,image/webp"
                       onchange="onFileSelected(this)" class="hidden">

                <div id="undoBanner" class="hidden mb-3 flex items-center gap-3 px-3 py-2 glass-amber rounded-xl">
                    <svg class="w-4 h-4 flex-shrink-0" style="color: rgb(var(--accent));" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span class="flex-1 text-xs truncate" style="color: rgb(var(--accent));">
                        File <strong id="undoFileName"></strong> dibatalkan
                    </span>
                    <button type="button" onclick="undoFile()"
                            class="text-xs font-bold underline flex-shrink-0" style="color: rgb(var(--brand));">
                        Urungkan
                    </button>
                </div>

                <div id="previewBox" class="hidden mb-3 p-3 glass rounded-xl" style="border-color: rgb(var(--success) / 0.3);">
                    <div style="display: flex; align-items: flex-start; gap: 16px;">
                        <div style="position: relative; flex-shrink: 0;">
                            <div onclick="openLightbox(document.getElementById('previewImg').src)"
                                 style="position: relative; width: 120px; height: 120px; border-radius: 12px; overflow: hidden; cursor: zoom-in; border: 2px solid rgb(var(--border)); box-shadow: var(--shadow-sm);"
                                 onmouseover="this.querySelector('.zoom-overlay').style.opacity='1'"
                                 onmouseout="this.querySelector('.zoom-overlay').style.opacity='0'">
                                <img id="previewImg" src="" alt="Preview"
                                     style="width: 120px; height: 120px; object-fit: cover; display: block;">
                                <div class="zoom-overlay"
                                     style="position: absolute; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.2s;">
                                    <svg width="22" height="22" fill="none" stroke="white" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                </div>
                            </div>
                            <button type="button" onclick="cancelFile()"
                                    style="position: absolute; top: -10px; right: -10px; width: 28px; height: 28px; background: rgb(var(--surface)); color: rgb(var(--danger)); border-radius: 50%; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 10; box-shadow: var(--shadow-md); padding: 0;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div style="flex: 1; min-width: 0; padding-top: 4px;">
                            <p class="text-[11px] font-bold uppercase mb-1" style="color: rgb(var(--brand));">Preview</p>
                            <p id="fileNamePreview" class="text-sm font-medium break-all" style="color: rgb(var(--text-primary));"></p>
                            <p class="text-xs mt-1" style="color: rgb(var(--text-muted));">Klik gambar untuk memperbesar.</p>
                        </div>
                    </div>
                </div>

                <div class="glass-input flex items-center gap-3 px-3 py-2">
                    <button type="button" onclick="document.getElementById('cancelBuktiInput').click()"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition flex-shrink-0"
                            style="background: rgb(var(--info-soft)); color: rgb(var(--info));">
                        Choose File
                    </button>
                    <span id="fileLabel" class="flex-1 min-w-0 text-xs break-all" style="color: rgb(var(--text-muted));">No file chosen</span>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="closeCancelModal()" class="glass-btn flex-1 py-2.5">Batal</button>
                <button type="submit" class="flex-1 py-2.5 text-white font-semibold rounded-xl transition hover:-translate-y-0.5" style="background: var(--gradient-danger); box-shadow: var(--shadow-md);">Ya, Batalkan</button>
            </div>
        </form>
    </div>
</div>

{{-- LIGHTBOX --}}
<div id="lightboxModal" class="fixed inset-0 hidden items-center justify-center p-4" style="z-index: 9999; background-color: rgba(0,0,0,0.9); backdrop-filter: blur(12px);">
    <button type="button" onclick="closeLightbox()"
            style="position: absolute; top: 20px; right: 20px; width: 44px; height: 44px; background: rgb(var(--danger)); color: white; border-radius: 50%; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: var(--shadow-lg);">
        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
    <img id="lightboxImg" src="" alt="Preview"
         onclick="event.stopPropagation()"
         style="max-width: 100%; max-height: 85vh; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.5); object-fit: contain;">
</div>
@endsection

@push('scripts')
<script>
    function onFileSelected(input) {
        const file = input.files[0];
        if (!file) return;
        const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) { alert('Hanya file gambar (JPG, PNG, WEBP).'); input.value = ''; return; }
        if (file.size > 2 * 1024 * 1024) { alert('Ukuran maksimal 2MB.'); input.value = ''; return; }

        document.getElementById('flagInput').value = '0';
        document.getElementById('previewImg').src = URL.createObjectURL(file);
        document.getElementById('previewBox').classList.remove('hidden');
        document.getElementById('fileNamePreview').textContent = file.name;
        document.getElementById('fileLabel').textContent = file.name;
        document.getElementById('fileLabel').style.color = 'rgb(var(--text-primary))';
        document.getElementById('undoBanner').classList.add('hidden');
    }

    function cancelFile() {
        const input = document.getElementById('cancelBuktiInput');
        if (!input.files || !input.files[0]) return;
        document.getElementById('flagInput').value = '1';
        document.getElementById('previewBox').classList.add('hidden');
        document.getElementById('fileLabel').textContent = 'No file chosen';
        document.getElementById('fileLabel').style.color = 'rgb(var(--text-muted))';
        document.getElementById('undoFileName').textContent = input.files[0].name;
        document.getElementById('undoBanner').classList.remove('hidden');
    }

    function undoFile() {
        const input = document.getElementById('cancelBuktiInput');
        if (!input.files || !input.files[0]) {
            document.getElementById('undoBanner').classList.add('hidden');
            return;
        }
        document.getElementById('flagInput').value = '0';
        const file = input.files[0];
        document.getElementById('previewImg').src = URL.createObjectURL(file);
        document.getElementById('previewBox').classList.remove('hidden');
        document.getElementById('fileNamePreview').textContent = file.name;
        document.getElementById('fileLabel').textContent = file.name;
        document.getElementById('fileLabel').style.color = 'rgb(var(--text-primary))';
        document.getElementById('undoBanner').classList.add('hidden');
    }

    function openLightbox(url) {
        if (!url) return;
        const lb = document.getElementById('lightboxModal');
        document.getElementById('lightboxImg').src = url;
        lb.classList.remove('hidden');
        lb.classList.add('flex');
    }

    function closeLightbox() {
        const lb = document.getElementById('lightboxModal');
        lb.classList.add('hidden');
        lb.classList.remove('flex');
        document.getElementById('lightboxImg').src = '';
    }

    document.getElementById('lightboxModal').addEventListener('click', function(e) {
        if (e.target === this) closeLightbox();
    });

    function openCancelModal(data) {
        const modal = document.getElementById('cancelModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        document.getElementById('cKode').textContent = data.kode;
        document.getElementById('cTotal').textContent = Number(data.total).toLocaleString('id-ID');
        document.getElementById('cancelForm').action = data.route;

        if (data.payment_method === 'Transfer' && data.payment_status === 'paid') {
            document.getElementById('refundInfo').classList.remove('hidden');
        } else {
            document.getElementById('refundInfo').classList.add('hidden');
        }

        const buktiWrap = document.getElementById('buktiTransferWrap');
        if (buktiWrap) {
            buktiWrap.style.display = (data.payment_method === 'COD') ? 'none' : '';
        }

        const input = document.getElementById('cancelBuktiInput');
        if (input) input.value = '';
        document.getElementById('flagInput').value = '0';
        document.getElementById('previewBox').classList.add('hidden');
        document.getElementById('undoBanner').classList.add('hidden');
        document.getElementById('fileLabel').textContent = 'No file chosen';
        document.getElementById('fileLabel').style.color = 'rgb(var(--text-muted))';
    }

    function closeCancelModal() {
        const modal = document.getElementById('cancelModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.getElementById('cancelModal').addEventListener('click', function(e) {
        if (e.target === this) closeCancelModal();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            if (!document.getElementById('lightboxModal').classList.contains('hidden')) {
                closeLightbox();
                return;
            }
            closeCancelModal();
        }
    });
</script>
@endpush