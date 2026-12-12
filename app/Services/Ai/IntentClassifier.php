<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiIntent;

/**
 * Klasifikasi maksud pertanyaan ke 8 kategori dan deteksi di luar lingkup
 * (FR-N03, FR-N06). Aturan berprioritas agar kata umum seperti "pesanan"
 * tidak salah memetakan pertanyaan pembayaran/pembatalan.
 */
final class IntentClassifier
{
    /** @var array<int, string> */
    private const OUT_OF_SCOPE = [
        'politik', 'presiden', 'pemilu', 'partai',
        'medis', 'dokter', 'obat', 'penyakit', 'diagnosis',
        'hukum', 'pasal', 'pengacara', 'gugatan',
        'tugas kuliah', 'matematika', 'fisika', 'kimia', 'esai kuliah',
        'resep', 'ramalan', 'agama', 'kripto', 'saham',
        'what is', 'how to', 'how do', 'can you', 'i want', 'i need',
        'please help', 'where is', 'when will', 'price of', 'sign up', 'tell me',
    ];

    /** @var array<string, array<int, string>> */
    private const PRIORITY_RULES = [
        'pengembalian_dana' => [
            'refund', 'pengembalian dana', 'dana kembali', 'uang kembali', 'kembalikan dana',
            'dikembalikan', 'dana escrow', 'dana saya', 'uang saya',
        ],
        'pembatalan' => ['batal', 'cancel', 'pembatalan'],
        'kendala_pesanan' => [
            'kendala', 'masalah', 'bermasalah', 'tidak sesuai', 'telat', 'terlambat', 'sengketa',
            'komplain', 'tidak rapi', 'kecewa', 'belum selesai', 'bukti', 'melaporkan', 'langkah',
        ],
        'syarat_ketentuan' => [
            'syarat', 'ketentuan', 's&k', 'kebijakan', 'privasi', 'dilarang', 'terlarang',
            'dilindungi', 'data pribadi', 'pelanggaran', 'sanksi', 'di luar platform',
        ],
        'verifikasi_penyedia' => [
            'verifikasi', 'ktm', 'selfie', 'badge', 'terverifikasi', 'rekening', 'pencairan',
        ],
        'pembayaran' => [
            'bayar', 'pembayaran', 'virtual account', 'qris', 'e-wallet', 'ewallet',
            'kedaluwarsa', 'data kartu', 'kartu kredit', 'kartu debit', 'gagal bayar', 'status pembayaran',
        ],
        'akun' => [
            'akun', 'login', 'masuk', 'kata sandi', 'password', 'otp', 'email', 'profil',
            'whatsapp', 'perangkat', 'sesi', 'keluar', 'hapus akun', 'nomor whatsapp',
        ],
        'pemesanan' => [
            'memesan', 'pesan jasa', 'order', 'booking', 'jadwal', 'titik temu', 'kuota',
            'pesanan baru', 'membuat pesanan', 'pilih jasa',
        ],
    ];

    /**
     * @return array{intent: AiIntent, confidence: float, out_of_scope: bool, matched: array<int, string>}
     */
    public function classify(string $text): array
    {
        $lower = mb_strtolower($text);

        foreach (self::OUT_OF_SCOPE as $keyword) {
            if (str_contains($lower, $keyword)) {
                return [
                    'intent' => AiIntent::LuarLingkup,
                    'confidence' => 0.9,
                    'out_of_scope' => true,
                    'matched' => [$keyword],
                ];
            }
        }

        foreach (self::PRIORITY_RULES as $category => $keywords) {
            $matches = array_values(array_filter(
                $keywords,
                fn (string $keyword): bool => str_contains($lower, $keyword),
            ));

            if ($matches !== []) {
                return [
                    'intent' => AiIntent::from($category),
                    'confidence' => min(0.95, 0.55 + (count($matches) * 0.1)),
                    'out_of_scope' => false,
                    'matched' => $matches,
                ];
            }
        }

        return [
            'intent' => AiIntent::Pemesanan,
            'confidence' => 0.3,
            'out_of_scope' => false,
            'matched' => [],
        ];
    }
}
