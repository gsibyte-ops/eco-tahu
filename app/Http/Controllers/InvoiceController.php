<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    private function loadInvoiceData(Pesanan $pesanan): array
    {
        $pesanan->loadMissing(['user', 'detail.produk', 'pembayaran', 'refund']);

        $toko = [
            'nama'    => config('toko.nama', 'EcoTahu Jember'),
            'alamat'  => config('toko.alamat', 'Jl. Mastrip, Sumbersari, Jember, Jawa Timur'),
            'telepon' => config('toko.whatsapp_display', '0838-3372-2986'),
            'email'   => config('toko.email', 'hello@ecotahu.id'),
            'website' => config('app.url', 'https://ecotahu.wstif-polije.com'),
        ];

        return compact('pesanan', 'toko');
    }

    /**
     * Halaman HTML Invoice siap cetak untuk User.
     */
    public function userShow(string $kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('invoice.show', array_merge(
            $this->loadInvoiceData($pesanan),
            [
                'pdfUrl'  => route('user.pesanan.invoicePdf', $pesanan->kode_pesanan),
                'backUrl' => route('user.pesanan.show', $pesanan->kode_pesanan),
                'isAdmin' => false,
            ]
        ));
    }

    /**
     * Unduh PDF Invoice resmi (DomPDF) untuk User.
     */
    public function userPdf(string $kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $filename = 'Invoice-' . $pesanan->kode_pesanan . '.pdf';
        $pdf = Pdf::loadView('invoice.pdf', $this->loadInvoiceData($pesanan))
            ->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Halaman HTML Invoice siap cetak untuk Admin.
     */
    public function adminShow(Pesanan $pesanan)
    {
        return view('invoice.show', array_merge(
            $this->loadInvoiceData($pesanan),
            [
                'pdfUrl'  => route('admin.pesanan.invoicePdf', $pesanan->id),
                'backUrl' => route('admin.pesanan.index', ['detail' => $pesanan->id]),
                'isAdmin' => true,
            ]
        ));
    }

    /**
     * Unduh PDF Invoice resmi (DomPDF) untuk Admin.
     */
    public function adminPdf(Pesanan $pesanan)
    {
        $filename = 'Invoice-' . $pesanan->kode_pesanan . '.pdf';
        $pdf = Pdf::loadView('invoice.pdf', $this->loadInvoiceData($pesanan))
            ->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Unduh PDF Invoice via Temporary Signed URL (khusus aplikasi Mobile Flutter).
     */
    public function signedPdf(Request $request, Pesanan $pesanan)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Tautan invoice sudah kedaluwarsa. Silakan buka ulang dari aplikasi EcoTahu.');
        }

        $filename = 'Invoice-' . $pesanan->kode_pesanan . '.pdf';
        $pdf = Pdf::loadView('invoice.pdf', $this->loadInvoiceData($pesanan))
            ->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
