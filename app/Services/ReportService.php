<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EscrowStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\VerificationStatus;
use App\Models\Escrow;
use App\Models\Pesanan;
use App\Models\Sengketa;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Models\Verifikasi;
use App\Support\Csv;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laporan operasional dan dashboard admin (FR-K01, FR-K11).
 */
final class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $ordersQuery = Pesanan::query()->whereBetween('created_at', [$from, $to]);

        $orders = (clone $ordersQuery)->count();

        $paid = (int) TransaksiPembayaran::query()
            ->where('status', PaymentStatus::Berhasil->value)
            ->whereBetween('dibayar_pada', [$from, $to])
            ->sum('nominal');

        $commission = (int) Escrow::query()
            ->whereBetween('created_at', [$from, $to])
            ->sum('komisi');

        $mdr = (int) TransaksiPembayaran::query()
            ->where('status', PaymentStatus::Berhasil->value)
            ->whereBetween('dibayar_pada', [$from, $to])
            ->sum('biaya_mdr');

        $disputes = Sengketa::query()->whereBetween('created_at', [$from, $to])->count();

        $topProviders = Pesanan::query()
            ->selectRaw('penyedia_id, COUNT(*) as jumlah')
            ->where('status', OrderStatus::Ditutup->value)
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('penyedia_id')
            ->orderByDesc('jumlah')
            ->limit(5)
            ->with('penyedia:id,nama')
            ->get()
            ->map(fn (Pesanan $row): array => [
                'penyedia_id' => $row->penyedia?->public_id,
                'nama' => $row->penyedia?->nama,
                'pesanan_selesai' => (int) $row->getAttribute('jumlah'),
            ])->all();

        return [
            'dari' => $from->toDateString(),
            'sampai' => $to->toDateString(),
            'jumlah_pesanan' => $orders,
            'nilai_transaksi' => $paid,
            'komisi_platform' => $commission,
            'biaya_gateway_mdr' => $mdr,
            'jumlah_sengketa' => $disputes,
            'tingkat_sengketa' => $orders === 0 ? 0.0 : round($disputes / $orders, 4),
            'jumlah_dibatalkan' => (clone $ordersQuery)->where('status', OrderStatus::Dibatalkan->value)->count(),
            'pengguna_baru' => User::query()->whereBetween('created_at', [$from, $to])->count(),
            'penyedia_teratas' => $topProviders,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        $success = TransaksiPembayaran::query()
            ->where('status', PaymentStatus::Berhasil->value)
            ->whereBetween('dibayar_pada', [$start, $end])
            ->count();

        $failed = TransaksiPembayaran::query()
            ->whereIn('status', [PaymentStatus::Gagal->value, PaymentStatus::Kedaluwarsa->value])
            ->whereBetween('updated_at', [$start, $end])
            ->count();

        return [
            'pesanan_hari_ini' => Pesanan::query()->whereBetween('created_at', [$start, $end])->count(),
            'nilai_transaksi_hari_ini' => (int) TransaksiPembayaran::query()
                ->where('status', PaymentStatus::Berhasil->value)
                ->whereBetween('dibayar_pada', [$start, $end])
                ->sum('nominal'),
            'pengguna_baru_hari_ini' => User::query()->whereBetween('created_at', [$start, $end])->count(),
            'sengketa_terbuka' => Sengketa::query()->whereIn('status', ['DIAJUKAN', 'DIPROSES'])->count(),
            'verifikasi_menunggu' => Verifikasi::query()->where('status', VerificationStatus::Menunggu->value)->count(),
            'tingkat_keberhasilan_pembayaran' => ($success + $failed) === 0
                ? 1.0
                : round($success / ($success + $failed), 4),
            'escrow_tertahan' => (int) Escrow::query()->where('status', EscrowStatus::Ditahan->value)->sum('nominal_ditahan'),
            'pesanan_aktif' => Pesanan::query()->whereIn('status', [
                OrderStatus::MenungguKonfirmasi->value,
                OrderStatus::MenungguBayar->value,
                OrderStatus::Diproses->value,
                OrderStatus::Dikerjakan->value,
                OrderStatus::Sengketa->value,
            ])->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function csv(array $summary): Response
    {
        $filename = 'laporan-kampusjasa-'.$summary['dari'].'-'.$summary['sampai'].'.csv';

        return response()->streamDownload(function () use ($summary): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, Csv::row(['Metrik', 'Nilai']));

            foreach ($summary as $key => $value) {
                if (is_array($value)) {
                    continue;
                }
                fputcsv($handle, Csv::row([$key, $value]));
            }

            fputcsv($handle, []);
            fputcsv($handle, Csv::row(['Penyedia Teratas', 'Jumlah Pesanan Selesai']));

            foreach ($summary['penyedia_teratas'] as $provider) {
                fputcsv($handle, Csv::row([$provider['nama'], $provider['pesanan_selesai']]));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function pdf(array $summary): Response
    {
        $pdf = Pdf::loadView('reports.summary', ['summary' => $summary])->setPaper('a4');

        return $pdf->download('laporan-kampusjasa-'.$summary['dari'].'-'.$summary['sampai'].'.pdf');
    }
}
