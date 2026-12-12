<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TermsVersion;
use Illuminate\Database\Seeder;

class TermsSeeder extends Seeder
{
    public function run(): void
    {
        TermsVersion::query()->updateOrCreate(
            ['nomor_versi' => '1.0'],
            [
                'berlaku_dari' => now()->subDay(),
                'ringkasan_perubahan' => 'Versi awal Syarat dan Ketentuan KampusJasa.',
                'isi_markdown' => <<<'MD'
# Syarat dan Ketentuan KampusJasa

**Versi 1.0**

## 1. Peran platform
KampusJasa adalah penyelenggara transaksi, bukan pemberi kerja. Pekerjaan dikerjakan oleh Penyedia Jasa dan menjadi tanggung jawab Penyedia Jasa.

## 2. Pembayaran
Seluruh pembayaran dilakukan melalui payment gateway resmi. Pembayaran tunai atau transfer langsung ke rekening Penyedia Jasa tidak dilindungi escrow dan tidak dapat disengketakan melalui platform.

## 3. Escrow dan pengembalian dana
Dana ditahan sampai pesanan selesai. Pengembalian dana mengikuti matriks pembatalan dan keputusan admin atas sengketa.

## 4. Kewajiban pengguna
Pengguna wajib memberikan data yang benar, menjaga kerahasiaan kata sandi, tidak memalsukan identitas, dan tidak melakukan transaksi di luar platform.

## 5. Layanan terlarang
Jasa akademik tidak sah, konten ilegal, jasa keuangan, jual beli data pribadi, kekerasan, penipuan, dan manipulasi reputasi dilarang.

## 6. Sanksi
Pelanggaran dikenai tangga sanksi: peringatan, pembatasan fitur, penangguhan, hingga blokir permanen.

## 7. Asisten AI
Asisten KampusJasa adalah asisten AI, bukan admin. Jawabannya bersifat informatif dan tidak mengikat platform. Keputusan refund, sanksi, dan penutupan akun hanya dibuat admin.

## 8. Data pribadi
Data pribadi diproses sesuai UU PDP. Foto KTM hanya diakses admin verifikator. Transkrip percakapan AI disimpan maksimal 90 hari.
MD,
            ],
        );
    }
}
