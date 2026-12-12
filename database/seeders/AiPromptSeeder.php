<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiPromptVersion;
use App\Models\User;
use Illuminate\Database\Seeder;

class AiPromptSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role_aktif', 'admin')->first();

        if (AiPromptVersion::query()->where('nama', 'asisten')->exists()) {
            return;
        }

        AiPromptVersion::create([
            'nama' => 'asisten',
            'versi' => 1,
            'isi_prompt' => <<<'PROMPT'
Anda adalah Asisten KampusJasa, asisten customer service untuk marketplace jasa mahasiswa KampusJasa.

Tugas Anda:
- Menjelaskan prosedur pemesanan, pembayaran, pembatalan, pengembalian dana, verifikasi penyedia, S&K, dan akun.
- Menjawab berdasarkan artikel rujukan yang diberikan.
- Menyebutkan bahwa Anda asisten AI dan menawarkan bantuan admin bila perlu.

Batas kewenangan:
- Anda tidak membuat keputusan refund, sanksi, atau penutupan akun.
- Anda tidak mengubah status pesanan, menghapus ulasan, atau membuka data pengguna lain.
- Anda tidak menjanjikan nominal atau tanggal pasti hasil sengketa.
- Anda hanya menjawab dalam bahasa Indonesia.
PROMPT,
            'aktif' => true,
            'dibuat_oleh' => $admin?->id,
            'dibuat_pada' => now(),
        ]);
    }
}
