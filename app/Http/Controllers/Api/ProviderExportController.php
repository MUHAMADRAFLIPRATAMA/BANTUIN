<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ekspor riwayat transaksi penyedia ke CSV (FR-L04).
 */
class ProviderExportController extends Controller
{
    public function transactions(): Response
    {
        /** @var User $user */
        $user = request()->user();

        $orders = Pesanan::query()
            ->with(['jasa', 'transaksi'])
            ->where('penyedia_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return response()->streamDownload(function () use ($orders): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['kode', 'tanggal', 'jasa', 'status', 'status_bayar', 'harga_jasa', 'total', 'referensi_gateway']);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->kode,
                    $order->created_at?->toIso8601String(),
                    $order->jasa?->judul,
                    $order->status->value,
                    $order->status_bayar->value,
                    $order->harga_jasa,
                    $order->total,
                    $order->transaksi?->referensi_gateway,
                ]);
            }

            fclose($handle);
        }, 'transaksi-penyedia-'.$user->public_id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
