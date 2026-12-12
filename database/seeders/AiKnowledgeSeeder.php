<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiKnowledgeArticle;
use App\Models\User;
use Illuminate\Database\Seeder;

class AiKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role_aktif', 'admin')->first();

        $articles = [
            [
                'judul' => 'Cara Memesan Jasa di KampusJasa',
                'kategori' => 'pemesanan',
                'isi' => "1. Buka halaman detail jasa dan tekan Pesan.\n2. Pilih tanggal, jam, dan titik temu di dalam zona layanan.\n3. Tambahkan opsi biaya bila diperlukan, lalu periksa ringkasan biaya.\n4. Konfirmasi pesanan. Penyedia memiliki waktu 15 menit untuk menerima.\n5. Setelah diterima, lakukan pembayaran dalam 60 menit.",
            ],
            [
                'judul' => 'Metode Pembayaran dan Status Pembayaran',
                'kategori' => 'pembayaran',
                'isi' => 'Pembayaran hanya melalui payment gateway: virtual account, QRIS, dan e-wallet. Halaman pembayaran hosted tidak menyimpan data kartu. Transaksi kedaluwarsa dalam 60 menit. Status pembayaran: MENUNGGU, BERHASIL, KEDALUWARSA, GAGAL, dan DIKEMBALIKAN.',
            ],
            [
                'judul' => 'Aturan Pembatalan Pesanan',
                'kategori' => 'pembatalan',
                'isi' => 'Pembatalan lebih dari 24 jam sebelum jadwal mengembalikan dana 100 persen. Kurang dari 24 jam, dana dikembalikan 50 persen dan sisanya menjadi kompensasi penyedia. Pembatalan oleh penyedia mengembalikan dana 100 persen dan menurunkan skor keandalan.',
            ],
            [
                'judul' => 'Pengembalian Dana dan Sengketa',
                'kategori' => 'pengembalian_dana',
                'isi' => 'Sengketa dapat diajukan dalam 3x24 jam setelah pesanan selesai. Dana escrow dibekukan sampai admin memutuskan. Admin dapat memutuskan refund penuh, sebagian, atau pekerjaan dilanjutkan. Keputusan akhir hanya dibuat admin berdasarkan bukti, bukan oleh asisten AI.',
            ],
            [
                'judul' => 'Verifikasi Penyedia Jasa',
                'kategori' => 'verifikasi_penyedia',
                'isi' => 'Penyedia wajib mengunggah foto KTM dan selfie. Admin meninjau pengajuan dan memberi keputusan dengan alasan. Jasa hanya tayang setelah penyedia terverifikasi. Nama pemilik rekening pencairan harus cocok dengan identitas penyedia.',
            ],
            [
                'judul' => 'Ringkasan Syarat dan Ketentuan',
                'kategori' => 'syarat_ketentuan',
                'isi' => 'Pengguna wajib menyetujui S&K versi terbaru saat registrasi, sebelum pesanan pertama, dan sebelum pencairan pertama. Transaksi di luar platform tidak dilindungi escrow. Layanan terlarang dilarang dan dikenai sanksi bertingkat.',
            ],
            [
                'judul' => 'Kendala Pesanan dan Cara Melapor',
                'kategori' => 'kendala_pesanan',
                'isi' => 'Bila pekerjaan tidak sesuai, buka detail pesanan dan gunakan fitur sengketa dengan kronologi dan bukti maksimal 10 berkas. Hubungi admin melalui tiket eskalasi bila butuh bantuan cepat. Jangan menyelesaikan pembayaran di luar platform.',
            ],
            [
                'judul' => 'Keamanan Akun dan Pemulihan Kata Sandi',
                'kategori' => 'akun',
                'isi' => 'Gunakan kata sandi minimal 10 karakter yang tidak bocor. OTP berlaku 5 menit dan sekali pakai. Tautan reset kata sandi berlaku 30 menit. Sesi berakhir setelah 30 menit tidak aktif. Jangan bagikan OTP kepada siapa pun.',
            ],
        ];

        foreach ($articles as $article) {
            AiKnowledgeArticle::query()->updateOrCreate(
                ['judul' => $article['judul']],
                [
                    'kategori' => $article['kategori'],
                    'isi_markdown' => $article['isi'],
                    'versi' => 1,
                    'status' => 'terbit',
                    'diubah_oleh' => $admin?->id,
                    'ditinjau_oleh' => $admin?->id,
                    'ditinjau_pada' => now(),
                    'diterbitkan_pada' => now(),
                ],
            );
        }
    }
}
