<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\MdrBearer;
use App\Models\Jasa;
use App\Models\JasaOpsi;
use App\Support\Rupiah;
use App\Support\Settings;

/**
 * Perhitungan biaya pesanan. Uang dalam rupiah bulat (NFR-27).
 */
final class OrderPricingService
{
    /**
     * @param  array<int, int>  $opsiIds
     * @return array{harga_jasa: int, biaya_tambahan: int, biaya_layanan: int, diskon: int, total: int, opsi: array<int, array{nama: string, harga: int, jasa_opsi_id: int}>, komisi_persen: float, mdr_bearer: string}
     */
    public function calculate(Jasa $jasa, array $opsiIds = [], int $diskon = 0): array
    {
        $hargaJasa = (int) $jasa->harga;

        $opsi = [];

        if ($opsiIds !== []) {
            $options = JasaOpsi::query()
                ->where('jasa_id', $jasa->id)
                ->whereIn('id', $opsiIds)
                ->get();

            foreach ($options as $option) {
                $opsi[] = [
                    'jasa_opsi_id' => $option->id,
                    'nama' => $option->nama,
                    'harga' => (int) $option->harga_tambahan,
                ];
            }
        }

        $biayaTambahan = array_sum(array_column($opsi, 'harga'));

        $biayaLayanan = Rupiah::percentOf(
            $hargaJasa,
            (float) Settings::get('platform.service_fee_percent', 0),
        );

        $diskon = max(0, min($diskon, $hargaJasa));

        $total = $hargaJasa + $biayaTambahan + $biayaLayanan - $diskon;

        return [
            'harga_jasa' => $hargaJasa,
            'biaya_tambahan' => (int) $biayaTambahan,
            'biaya_layanan' => (int) $biayaLayanan,
            'diskon' => (int) $diskon,
            'total' => (int) $total,
            'opsi' => $opsi,
            'komisi_persen' => (float) Settings::get('platform.commission_percent', 7),
            'mdr_bearer' => (string) Settings::get('platform.mdr_bearer', MdrBearer::Platform->value),
        ];
    }
}
