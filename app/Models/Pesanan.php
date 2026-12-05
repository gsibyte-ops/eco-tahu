<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'user_id',
        'kode_pesanan',
        'nomor_invoice',
        'subtotal',
        'diskon',
        'ongkir',
        'kode_unik',
        'jarak_km',
        'lat_tujuan',
        'lng_tujuan',
        'lat_kurir',
        'lng_kurir',
        'lokasi_updated_at',
        'pakai_pin',
        'total_harga',
        'payment_method',
        'delivery_type',
        'bank_tujuan',
        'va_number',
        'payment_status',
        'order_status',
        'estimasi_menit',
        'estimasi_tiba',
        'status_kurir',
        'alasan_batal',
        'alamat_pengiriman',
        'no_telepon_penerima',
        'kecamatan',
        'catatan',
        'tanggal_order',
        'expired_at',
    ];

    protected $appends = ['status_kurir_label', 'nominal_asli', 'invoice_number'];

    protected $casts = [
        'tanggal_order'     => 'datetime',
        'expired_at'        => 'datetime',
        'estimasi_tiba'     => 'datetime',
        'lokasi_updated_at' => 'datetime',
        'estimasi_menit'    => 'integer',
        'kode_unik'         => 'integer',
        'diskon'            => 'float',
        'jarak_km'          => 'float',
        'lat_tujuan'        => 'float',
        'lng_tujuan'        => 'float',
        'lat_kurir'         => 'float',
        'lng_kurir'         => 'float',
        'pakai_pin'         => 'boolean',
        'total_harga'       => 'float',
    ];

    protected static function booted(): void
    {
        static::created(function (self $pesanan) {
            if (empty($pesanan->nomor_invoice)) {
                $ym = ($pesanan->tanggal_order ?? now())->format('Ym');
                $invoiceNo = sprintf('INV/ET/%s/%05d', $ym, (int) $pesanan->id);
                $pesanan->forceFill(['nomor_invoice' => $invoiceNo])->saveQuietly();
            }
        });
    }

    /**
     * Generate 3-digit unique payment code (Flip-style: 101-999)
     * that does not collide with any active pending Transfer order.
     */
    public static function generateKodeUnik(int $baseTotal): int
    {
        $activePending = self::where('payment_method', 'Transfer')
            ->where('payment_status', 'pending')
            ->where('order_status', 'pending')
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->get(['kode_unik', 'total_harga']);

        $usedTotals = [];
        $usedCodes = [];
        foreach ($activePending as $row) {
            $usedTotals[(int) round((float) $row->total_harga)] = true;
            if ((int) $row->kode_unik > 0) {
                $usedCodes[(int) $row->kode_unik] = true;
            }
        }

        // Prioritaskan kode 101-999 yang benar-benar unik baik kodenya maupun nominal total akhirnya
        for ($attempt = 0; $attempt < 150; $attempt++) {
            $code = random_int(101, 999);
            if (!isset($usedCodes[$code]) && !isset($usedTotals[$baseTotal + $code])) {
                return $code;
            }
        }

        // Fallback deterministik: cari slot pertama yang total akhirnya belum dipakai
        for ($code = 101; $code <= 999; $code++) {
            if (!isset($usedTotals[$baseTotal + $code])) {
                return $code;
            }
        }

        return random_int(101, 999);
    }

    public function getNominalAsliAttribute(): int
    {
        return max(0, (int) round((float) $this->total_harga) - (int) ($this->kode_unik ?? 0));
    }

    public function getInvoiceNumberAttribute(): string
    {
        if (!empty($this->nomor_invoice)) {
            return (string) $this->nomor_invoice;
        }
        $ym = ($this->tanggal_order ?? $this->created_at ?? now())->format('Ym');
        return sprintf('INV/ET/%s/%05d', $ym, (int) $this->id);
    }

    public function getSignedInvoicePdfUrl(int $minutes = 60): string
    {
        return URL::temporarySignedRoute(
            'invoice.signed.pdf',
            now()->addMinutes($minutes),
            ['pesanan' => $this->id]
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detail()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class);
    }

    public function refund()
    {
        return $this->hasOne(Refund::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function isExpired(): bool
    {
        return $this->expired_at
            && $this->expired_at->isPast()
            && $this->payment_status === 'pending'
            && $this->order_status === 'pending';
    }

    public function getDeliveryLabelAttribute(): string
    {
        if ($this->delivery_type === 'pickup') {
            return 'Ambil di Tempat';
        }
        return 'Diantar';
    }

    public static function courierStatusLabels(): array
    {
        return [
            'menyiapkan'      => 'Admin sedang menyiapkan pesananmu',
            'menuju_lokasi'   => 'Kurir sedang dalam perjalanan menuju lokasimu',
            'hampir_sampai'   => 'Kurir sudah dekat di sekitar lokasimu',
            'sudah_di_lokasi' => 'Kurir sudah tiba di lokasi tujuan',
            'siap_diambil'    => 'Pesanan sudah siap diambil di lokasi EcoTahu',
        ];
    }

    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
        return round($earthRadiusKm * $c, 3);
    }

    public static function defaultEtaMinutes(self $pesanan): int
    {
        if ($pesanan->delivery_type === 'pickup') {
            return 15;
        }
        $km = (float) ($pesanan->jarak_km ?? 2);
        if ($km > 0 && $km < 1.0) {
            return max(3, (int) ceil($km * 5));
        }
        return max(10, min(120, 10 + (int) ceil($km * 3)));
    }

    public function getStatusKurirLabelAttribute(): ?string
    {
        if (!$this->status_kurir) {
            return null;
        }
        if ($this->status_kurir === 'hampir_sampai' && $this->estimasi_menit) {
            return "Kurir sudah dekat di sekitar lokasimu (±{$this->estimasi_menit} menit lagi)";
        }
        return self::courierStatusLabels()[$this->status_kurir] ?? ucfirst(str_replace('_', ' ', $this->status_kurir));
    }

    public function isTrackingActive(): bool
    {
        return $this->order_status === 'dikirim'
            && $this->lat_kurir !== null
            && $this->lng_kurir !== null
            && $this->lokasi_updated_at !== null
            && $this->lokasi_updated_at->diffInMinutes(now()) < 5;
    }
}
