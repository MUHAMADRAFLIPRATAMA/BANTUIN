<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LayananTerlarang;
use Illuminate\Database\Seeder;

class ForbiddenServiceSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'kategori' => 'Jasa akademik tidak sah',
                'kata_kunci' => 'joki, jokian, jasa skripsi, jasa tesis, jasa disertasi, pengerjaan tugas, jasa ujian, joki absensi, joki presensi',
            ],
            [
                'kategori' => 'Konten ilegal',
                'kata_kunci' => 'judi, slot online, narkoba, ganja, sabu, senjata, pornografi, konten dewasa',
            ],
            [
                'kategori' => 'Jasa keuangan',
                'kata_kunci' => 'pinjol, pinjaman uang, investasi, titip dana, penagihan utang, jasa utang',
            ],
            [
                'kategori' => 'Identitas dan data',
                'kata_kunci' => 'jual akun, jual data pribadi, sertifikat palsu, ijazah palsu, dokumen palsu',
            ],
            [
                'kategori' => 'Kekerasan dan jasa berisiko',
                'kata_kunci' => 'jasa kekerasan, preman, balas dendam, pengeroyokan',
            ],
            [
                'kategori' => 'Penipuan',
                'kata_kunci' => 'cepat kaya, investasi bodong, money game, ponzi, jasa penipuan',
            ],
            [
                'kategori' => 'Manipulasi reputasi',
                'kata_kunci' => 'ulasan palsu, pesanan fiktif, jual ulasan, beli ulasan',
            ],
        ];

        foreach ($rules as $rule) {
            LayananTerlarang::query()->updateOrCreate(
                ['kategori' => $rule['kategori']],
                ['kata_kunci' => $rule['kata_kunci'], 'aktif' => true],
            );
        }
    }
}
