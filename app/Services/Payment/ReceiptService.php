<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kuitansi PDF per pesanan (FR-G16).
 */
final class ReceiptService
{
    public function render(Pesanan $pesanan): Response
    {
        $pesanan->load(['user', 'penyedia.penyediaProfil', 'jasa', 'opsi', 'transaksi', 'escrow']);

        $pdf = Pdf::loadView('receipts.order', [
            'pesanan' => $pesanan,
        ])->setPaper('a4');

        return $pdf->download('kuitansi-'.$pesanan->kode.'.pdf');
    }
}
