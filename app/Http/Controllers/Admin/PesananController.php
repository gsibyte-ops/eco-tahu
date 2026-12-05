<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Notifications\UpdatePesanan; // TAMBAHAN
use Illuminate\Http\Request;
use Carbon\Carbon;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $query = Pesanan::with(['user', 'detail', 'refund', 'pembayaran'])
            ->orderByDesc('tanggal_order');

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('kode_pesanan', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$q}%"))
                ->orWhereHas('detail', fn ($d) => $d->where('nama_item', 'like', "%{$q}%"));
            });
        }

        $dari = $request->filled('dari') ? $request->dari : null;
        $sampai = $request->filled('sampai') ? $request->sampai : null;

        if ($dari && Carbon::parse($dari)->isFuture()) {
            $dari = now()->format('Y-m-d');
        }
        if ($sampai && Carbon::parse($sampai)->isFuture()) {
            $sampai = now()->format('Y-m-d');
        }

        if ($dari && $sampai && Carbon::parse($dari)->gt(Carbon::parse($sampai))) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        if ($dari) {
            $query->where('tanggal_order', '>=', $dari . ' 00:00:00');
        }
        if ($sampai) {
            $query->where('tanggal_order', '<=', $sampai . ' 23:59:59');
        }

        $pesanan = $query->paginate(10)->withQueryString();

        $modalPayloads = $pesanan->getCollection()
            ->mapWithKeys(fn (Pesanan $p) => [$p->id => $this->buildModalPayload($p)])
            ->all();

        $openPesananModal = null;
        if ($request->filled('detail')) {
            $openOrder = Pesanan::with(['user', 'detail', 'refund', 'pembayaran'])
                ->find((int) $request->detail);
            if ($openOrder) {
                $openPesananModal = $this->buildModalPayload($openOrder);
            }
        }

        $stats = [
            'pending' => Pesanan::where('order_status', 'pending')->count(),
            'diproses' => Pesanan::where('order_status', 'diproses')->count(),
            'dikirim' => Pesanan::where('order_status', 'dikirim')->count(),
            'selesai' => Pesanan::where('order_status', 'selesai')->count(),
            'dibatalkan' => Pesanan::where('order_status', 'dibatalkan')->count(),
        ];

        return view('admin.pesanan.index', compact('pesanan', 'stats', 'modalPayloads', 'openPesananModal'));
    }

    public function show(Pesanan $pesanan)
    {
        return redirect()->route('admin.pesanan.index', ['detail' => $pesanan->id]);
    }

    private function buildModalPayload(Pesanan $p): array
    {
        $sisaJarakKm = null;
        if ($p->lat_kurir !== null && $p->lng_kurir !== null && $p->lat_tujuan !== null && $p->lng_tujuan !== null) {
            $sisaJarakKm = round(Pesanan::haversineKm($p->lat_kurir, $p->lng_kurir, $p->lat_tujuan, $p->lng_tujuan), 2);
        }

        return [
            'id' => $p->id,
            'kode' => $p->kode_pesanan,
            'nomor_invoice' => $p->invoice_number,
            'order_status' => $p->order_status,
            'tanggal' => $p->tanggal_order->format('d M Y, H:i'),
            'alamat' => $p->alamat_pengiriman,
            'catatan' => $p->catatan,
            'subtotal' => (int) $p->subtotal,
            'diskon' => (int) ($p->diskon ?? 0),
            'ongkir' => (int) $p->ongkir,
            'kode_unik' => (int) ($p->kode_unik ?? 0),
            'nominal_asli' => $p->nominal_asli,
            'jarak_km' => (float) $p->jarak_km,
            'sisa_jarak_km' => $sisaJarakKm,
            'total_harga' => (int) round((float) $p->total_harga),
            'payment_method' => $p->payment_method,
            'payment_status' => $p->payment_status,
            'bank_tujuan' => $p->bank_tujuan,
            'va_number' => $p->va_number,
            'alasan_batal' => $p->alasan_batal,
            'delivery_type' => $p->delivery_type,
            'delivery_label' => $p->delivery_label,
            'estimasi_menit' => (int) ($p->estimasi_menit ?? Pesanan::defaultEtaMinutes($p)),
            'has_saved_eta' => $p->estimasi_menit !== null && $p->estimasi_tiba !== null,
            'estimasi_tiba_wib' => $p->estimasi_tiba
                ? $p->estimasi_tiba->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                : null,
            'status_kurir' => $p->status_kurir ?? ($p->order_status === 'dikirim'
                ? ($p->delivery_type === 'pickup' ? 'siap_diambil' : 'menuju_lokasi')
                : 'menyiapkan'),
            'status_kurir_label' => $p->status_kurir_label,
            'is_tracking_active' => $p->lat_kurir !== null && $p->lng_kurir !== null,
            'lokasi_updated_at' => $p->lokasi_updated_at?->toIso8601String(),
            'user' => [
                'username' => $p->user->username ?? '-',
                'email' => $p->user->email ?? '-',
                'no_telepon' => $p->user->no_telepon ?? '-',
            ],
            'items' => $p->detail->map(fn ($d) => [
                'nama' => $d->nama_item,
                'harga' => (int) $d->harga_satuan,
                'qty' => $d->jumlah,
                'subtotal' => (int) $d->subtotal,
            ])->values()->toArray(),
            'pembayaran' => $p->pembayaran ? [
                'status' => $p->pembayaran->status_pembayaran,
                'bukti' => $p->pembayaran->bukti_transfer ? asset('storage/' . $p->pembayaran->bukti_transfer) : null,
            ] : null,
            'refund' => $p->refund ? [
                'nominal' => (int) $p->refund->nominal_refund,
                'alasan' => $p->refund->alasan_batal,
                'status' => $p->refund->status_refund,
                'nama_bank' => $p->refund->nama_bank,
                'nomor_rekening' => $p->refund->nomor_rekening,
                'atas_nama' => $p->refund->atas_nama,
            ] : null,
            'route_update_status' => route('admin.pesanan.updateStatus', $p->id),
            'route_verifikasi' => route('admin.pesanan.verifikasi', $p->id),
            'route_batalkan' => route('admin.pesanan.batalkan', $p->id),
            'route_start_tracking' => route('admin.pesanan.startTracking', $p->id),
            'route_update_lokasi' => route('admin.pesanan.updateLokasi', $p->id),
            'route_stop_tracking' => route('admin.pesanan.stopTracking', $p->id),
            'route_invoice' => route('admin.pesanan.invoice', $p->id),
            'route_invoice_pdf' => route('admin.pesanan.invoicePdf', $p->id),
        ];
    }

    public function updateStatus(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'order_status'   => 'required|in:pending,diproses,dikirim,selesai,dibatalkan',
            'estimasi_menit' => 'nullable|integer|min:1|max:1440',
            'status_kurir'   => 'nullable|in:menyiapkan,menuju_lokasi,hampir_sampai,sudah_di_lokasi,siap_diambil',
            'lat_kurir'      => 'nullable|numeric|between:-90,90',
            'lng_kurir'      => 'nullable|numeric|between:-180,180',
        ]);

        $previousStatus = $pesanan->order_status;
        $isEtaOnlyUpdate = $previousStatus === 'dikirim' && $request->order_status === 'dikirim';
        $data = ['order_status' => $request->order_status];

        if ($request->order_status !== 'dikirim') {
            $data['lat_kurir'] = null;
            $data['lng_kurir'] = null;
            $data['lokasi_updated_at'] = null;
        } elseif ($request->filled('lat_kurir') && $request->filled('lng_kurir')) {
            $data['lat_kurir'] = (float) $request->lat_kurir;
            $data['lng_kurir'] = (float) $request->lng_kurir;
            $data['lokasi_updated_at'] = now();
        }

        if (in_array($request->order_status, ['diproses', 'dikirim'], true)) {
            $etaMenit = $request->filled('estimasi_menit')
                ? (int) $request->estimasi_menit
                : ($pesanan->estimasi_menit ?: Pesanan::defaultEtaMinutes($pesanan));

            if ($request->filled('status_kurir')) {
                $courierStatus = $request->status_kurir;
            } elseif ($request->order_status === 'diproses') {
                $courierStatus = 'menyiapkan';
            } elseif ($isEtaOnlyUpdate && $pesanan->status_kurir) {
                $courierStatus = $pesanan->status_kurir;
            } else {
                $courierStatus = $pesanan->delivery_type === 'pickup' ? 'siap_diambil' : 'menuju_lokasi';
            }

            $etaAt = now()->addMinutes($etaMenit);
            $data['estimasi_menit'] = $etaMenit;
            $data['estimasi_tiba']  = $etaAt;
            $data['status_kurir']   = $courierStatus;
        } else {
            $data['status_kurir'] = null;
        }

        if ($request->order_status === 'selesai' && $pesanan->payment_method === 'COD' && $pesanan->payment_status === 'pending') {
            $data['payment_status'] = 'paid';
            if ($pesanan->pembayaran) {
                $pesanan->pembayaran->update(['status_pembayaran' => 'verified', 'tanggal_bayar' => now()]);
            } else {
                $pesanan->pembayaran()->create([
                    'metode_pembayaran' => 'COD',
                    'status_pembayaran' => 'verified',
                    'jumlah_bayar' => $pesanan->total_harga,
                    'tanggal_bayar' => now(),
                ]);
            }
        }

        $pesanan->update($data);
        $pesanan->refresh();

        $etaClock = $pesanan->estimasi_tiba
            ? $pesanan->estimasi_tiba->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
            : null;
        $etaText = $pesanan->estimasi_menit
            ? ($etaClock ? "±{$pesanan->estimasi_menit} menit (sekitar {$etaClock})" : "±{$pesanan->estimasi_menit} menit")
            : null;

        if ($request->order_status === 'diproses') {
            $notifMsg = "Pesanan #{$pesanan->kode_pesanan} sudah dikonfirmasi! Admin sedang menyiapkan tahu segarmu ya.";
        } elseif ($request->order_status === 'dikirim') {
            if ($pesanan->delivery_type === 'pickup') {
                $notifMsg = "Pesanan #{$pesanan->kode_pesanan} sudah siap diambil di lokasi EcoTahu ya!";
            } elseif ($isEtaOnlyUpdate) {
                $notifMsg = $etaText
                    ? "Update pesanan #{$pesanan->kode_pesanan}: estimasi tiba disesuaikan menjadi {$etaText}. Mohon ditunggu ya!"
                    : "Update pesanan #{$pesanan->kode_pesanan}: info pengantaran telah diperbarui.";
            } else {
                $notifMsg = $etaText
                    ? "Pesanan #{$pesanan->kode_pesanan} sudah di jalan menuju lokasimu! Estimasi tiba {$etaText}."
                    : "Pesanan #{$pesanan->kode_pesanan} sudah di jalan menuju lokasimu!";
            }
        } elseif ($request->order_status === 'selesai') {
            $notifMsg = "Pesanan #{$pesanan->kode_pesanan} telah selesai! Terima kasih sudah berbelanja di EcoTahu, semoga sehat selalu.";
        } else {
            $notifMsg = "Status pesanan #{$pesanan->kode_pesanan} kamu berubah menjadi: " . ucfirst($request->order_status) . '.';
        }

        $pesanan->user->notify(new UpdatePesanan(
            $notifMsg,
            route('user.pesanan.show', $pesanan->kode_pesanan)
        ));

        if ($request->order_status === 'dikirim' && $pesanan->lat_kurir !== null && $pesanan->lng_kurir !== null) {
            $this->applyCourierGeofencing($pesanan, (float) $pesanan->lat_kurir, (float) $pesanan->lng_kurir);
        }

        $refundBaru = null;
        if ($request->order_status === 'dibatalkan'
            && $pesanan->payment_method === 'Transfer'
            && $pesanan->payment_status === 'paid'
            && !$pesanan->refund) {

            $refundBaru = Refund::create([
                'pesanan_id' => $pesanan->id,
                'nominal_refund' => $pesanan->total_harga,
                'alasan_batal' => 'Dibatalkan oleh admin',
                'status_refund' => 'pending',
            ]);
        }

        if ($refundBaru) {
            return redirect()->route('admin.refund.show', $refundBaru->id)
                ->with('success', 'Pesanan Transfer dibatalkan. Silakan proses refund di halaman ini.');
        }

        if ($request->order_status === 'dikirim' && $pesanan->delivery_type === 'delivery') {
            $msg = $isEtaOnlyUpdate
                ? 'Estimasi tiba berhasil diperbarui dan notifikasi telah dikirim!'
                : 'Pesanan mulai diantar! Live tracking GPS kurir langsung aktif.';
            return redirect()->route('admin.pesanan.index', ['detail' => $pesanan->id])
                ->with('success', $msg);
        }

        return redirect()->back()->with('success', 'Status pesanan berhasil diperbarui!');
    }

    public function batalkan(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ]);

        foreach ($pesanan->detail as $d) {
            if ($d->produk_id) {
                \App\Models\Produk::where('id', $d->produk_id)->increment('stok', $d->jumlah);
            }
        }

        $pesanan->update([
            'order_status' => 'dibatalkan',
            'alasan_batal' => $request->alasan_batal,
            'lat_kurir' => null,
            'lng_kurir' => null,
            'lokasi_updated_at' => null,
        ]);

        // KIRIM NOTIFIKASI KE USER
        $pesanan->user->notify(new UpdatePesanan(
            "Pesanan #{$pesanan->kode_pesanan} dibatalkan. Alasan: {$request->alasan_batal}",
            route('user.pesanan.show', $pesanan->kode_pesanan)
        ));

        $refundBaru = null;
        if ($pesanan->payment_method === 'Transfer'
            && $pesanan->payment_status === 'paid'
            && !$pesanan->refund) {

            $refundBaru = Refund::create([
                'pesanan_id' => $pesanan->id,
                'nominal_refund' => $pesanan->total_harga,
                'alasan_batal' => $request->alasan_batal,
                'status_refund' => 'pending',
            ]);
        }

        if ($refundBaru) {
            return redirect()->route('admin.refund.show', $refundBaru->id)
                ->with('success', 'Pesanan Transfer dibatalkan. Silakan proses refund di halaman ini.');
        }

        return redirect()->back()
            ->with('success', 'Pesanan berhasil dibatalkan dan alasan telah dicatat!');
    }

    public function verifikasiPembayaran(Pesanan $pesanan)
    {
        if (!$pesanan->pembayaran) {
            $pesanan->pembayaran()->create([
                'metode_pembayaran' => $pesanan->payment_method,
                'status_pembayaran' => 'verified',
                'jumlah_bayar' => $pesanan->total_harga,
                'tanggal_bayar' => now(),
            ]);
        } else {
            $pesanan->pembayaran->update([
                'status_pembayaran' => 'verified',
                'tanggal_bayar' => now(),
            ]);
        }

        // OTOMATIS PROSES + SET ETA DEFAULT SETELAH VERIFIKASI (One-Click Action)
        $etaMenit = $pesanan->estimasi_menit ?: Pesanan::defaultEtaMinutes($pesanan);
        $etaAt = now()->addMinutes($etaMenit);

        $pesanan->update([
            'payment_status' => 'paid',
            'order_status'   => 'diproses',
            'estimasi_menit' => $etaMenit,
            'estimasi_tiba'  => $etaAt,
            'status_kurir'   => 'menyiapkan',
        ]);

        $pesanan->user->notify(new UpdatePesanan(
            "Pembayaran pesanan #{$pesanan->kode_pesanan} sudah kami terima! Admin sedang menyiapkan tahu segarmu ya.",
            route('user.pesanan.show', $pesanan->kode_pesanan)
        ));

        return redirect()->back()->with('success', 'Pembayaran berhasil diverifikasi dan pesanan sedang diproses!');
    }

    // Tracking GPS kurir & geofencing otomatis

    private function applyCourierGeofencing(Pesanan $pesanan, float $lat, float $lng): array
    {
        $sisaJarakKm = null;
        $event = null;

        if ($pesanan->delivery_type === 'delivery' && $pesanan->lat_tujuan !== null && $pesanan->lng_tujuan !== null) {
            $sisaJarakKm = Pesanan::haversineKm($lat, $lng, (float) $pesanan->lat_tujuan, (float) $pesanan->lng_tujuan);
            $liveEtaMenit = max(1, (int) ceil($sisaJarakKm * 3));
            $jarakAwalKm = (float) ($pesanan->jarak_km ?? 0);

            if ($sisaJarakKm <= 0.10) {
                $wasArrived = $pesanan->status_kurir === 'sudah_di_lokasi';
                $pesanan->update([
                    'status_kurir'   => 'sudah_di_lokasi',
                    'estimasi_menit' => 1,
                    'estimasi_tiba'  => now()->addMinute(),
                ]);
                if (!$wasArrived) {
                    $event = 'sudah_di_lokasi';
                    $pesanan->user->notify(new UpdatePesanan(
                        "Kurir EcoTahu sudah tiba di lokasi tujuan untuk pesanan #{$pesanan->kode_pesanan}! Silakan temui kurir untuk menerima pesananmu ya.",
                        route('user.pesanan.show', $pesanan->kode_pesanan)
                    ));
                }
            } elseif ($jarakAwalKm >= 1.0 && $sisaJarakKm <= 0.50) {
                $wasNearby = in_array($pesanan->status_kurir, ['hampir_sampai', 'sudah_di_lokasi'], true);
                $pesanan->update([
                    'status_kurir'   => 'hampir_sampai',
                    'estimasi_menit' => $liveEtaMenit,
                    'estimasi_tiba'  => now()->addMinutes($liveEtaMenit),
                ]);
                if (!$wasNearby) {
                    $event = 'hampir_sampai';
                    $pesanan->user->notify(new UpdatePesanan(
                        "Siap-siap ya! Kurir pesanan #{$pesanan->kode_pesanan} sudah dekat di sekitar lokasimu (±{$liveEtaMenit} menit lagi).",
                        route('user.pesanan.show', $pesanan->kode_pesanan)
                    ));
                }
            } else {
                $pesanan->update([
                    'estimasi_menit' => $liveEtaMenit,
                    'estimasi_tiba'  => now()->addMinutes($liveEtaMenit),
                ]);
            }

            $pesanan->refresh();
        }

        return [
            'sisa_jarak_km' => $sisaJarakKm !== null ? round($sisaJarakKm, 2) : null,
            'status_kurir' => $pesanan->status_kurir,
            'status_kurir_label' => $pesanan->status_kurir_label,
            'estimasi_menit' => $pesanan->estimasi_menit,
            'estimasi_tiba_wib' => $pesanan->estimasi_tiba
                ? $pesanan->estimasi_tiba->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                : null,
            'geofence_event' => $event,
        ];
    }

    public function startTracking(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        if ($pesanan->order_status !== 'dikirim') {
            return response()->json(['success' => false, 'message' => 'Status pesanan harus "dikirim".'], 422);
        }

        $pesanan->update([
            'lat_kurir' => (float) $request->lat,
            'lng_kurir' => (float) $request->lng,
            'lokasi_updated_at' => now(),
        ]);

        $geo = $this->applyCourierGeofencing($pesanan, (float) $request->lat, (float) $request->lng);

        return response()->json(array_merge([
            'success' => true,
            'message' => 'Tracking dimulai.',
            'updated_at' => $pesanan->lokasi_updated_at->toIso8601String(),
        ], $geo));
    }

    public function updateLokasi(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        if ($pesanan->order_status !== 'dikirim') {
            return response()->json(['success' => false, 'message' => 'Tracking tidak aktif.'], 422);
        }

        $pesanan->update([
            'lat_kurir' => (float) $request->lat,
            'lng_kurir' => (float) $request->lng,
            'lokasi_updated_at' => now(),
        ]);

        $geo = $this->applyCourierGeofencing($pesanan, (float) $request->lat, (float) $request->lng);

        return response()->json(array_merge([
            'success' => true,
            'updated_at' => $pesanan->lokasi_updated_at->toIso8601String(),
        ], $geo));
    }

    public function stopTracking(Pesanan $pesanan)
    {
        $pesanan->update([
            'lat_kurir' => null,
            'lng_kurir' => null,
            'lokasi_updated_at' => null,
        ]);

        return response()->json(['success' => true, 'message' => 'Tracking dihentikan.']);
    }
}