<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Pesanan;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pesanan
 */
class PesananResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $peran = 'lainnya';

        if ($user !== null) {
            if ($this->user_id === $user->id) {
                $peran = 'user';
            } elseif ($this->penyedia_id === $user->id) {
                $peran = 'penyedia';
            } elseif ($user->isAdmin()) {
                $peran = 'admin';
            }
        }

        return [
            'id' => $this->public_id,
            'kode' => $this->kode,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_bayar' => $this->status_bayar->value,
            'jadwal_mulai' => Time::toApi($this->jadwal_mulai),
            'alamat' => $this->alamat,
            'catatan' => $this->catatan,
            'harga_jasa' => (int) $this->harga_jasa,
            'biaya_tambahan' => (int) $this->biaya_tambahan,
            'biaya_layanan' => (int) $this->biaya_layanan,
            'diskon' => (int) $this->diskon,
            'total' => (int) $this->total,
            'peran_saya' => $peran,
            'aksi_tersedia' => $this->availableActions($peran),
            'jasa' => $this->whenLoaded('jasa', fn () => $this->jasa === null ? null : [
                'id' => $this->jasa->public_id,
                'judul' => $this->jasa->judul,
            ]),
            'penyedia' => $this->whenLoaded('penyedia', fn () => [
                'id' => $this->penyedia->public_id,
                'nama' => $this->penyedia->penyediaProfil->nama_tampilan,
            ]),
            'pembeli' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->public_id,
                'nama' => $this->user->nama,
            ]),
            'titik_temu' => $this->whenLoaded('titikTemu', fn () => [
                'id' => $this->titikTemu->public_id,
                'nama' => $this->titikTemu->nama,
                'lat' => (float) $this->titikTemu->lat,
                'lng' => (float) $this->titikTemu->lng,
            ]),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function availableActions(string $peran): array
    {
        $status = $this->status;
        $actions = [];

        if ($peran === 'penyedia') {
            if ($status === OrderStatus::MenungguKonfirmasi) {
                $actions = ['terima', 'tolak'];
            } elseif ($status === OrderStatus::Diproses) {
                $actions = ['mulai', 'batalkan'];
            } elseif ($status === OrderStatus::Dikerjakan) {
                $actions = ['selesaikan', 'batalkan'];
            }
        }

        if ($peran === 'user') {
            if ($status === OrderStatus::MenungguKonfirmasi) {
                $actions = ['batalkan'];
            } elseif ($status === OrderStatus::MenungguBayar) {
                $actions = ['bayar', 'batalkan'];
            } elseif ($status === OrderStatus::Selesai) {
                $actions = ['konfirmasi'];
            } elseif (in_array($status, [OrderStatus::Diproses, OrderStatus::Dikerjakan], true)) {
                $actions = ['batalkan'];
            }
        }

        if ($peran === 'admin') {
            $actions = ['pantau'];
        }

        return $actions;
    }
}
