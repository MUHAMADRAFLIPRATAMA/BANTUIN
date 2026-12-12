<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\JadwalJasa;
use App\Models\Jasa;
use App\Models\JasaArea;
use App\Models\JasaFoto;
use App\Models\Kategori;
use App\Models\PenyediaProfil;
use App\Models\Portofolio;
use App\Models\TitikTemu;
use App\Models\User;
use App\Models\ZonaLayanan;
use Illuminate\Database\Seeder;

/**
 * Data demo. Jangan dijalankan di produksi.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        $password = 'Demo123456!';

        $buyer = User::query()->updateOrCreate(
            ['email' => 'demo.pembeli@kampus.ac.id'],
            [
                'nama' => 'Rina Demo',
                'no_whatsapp' => '081200000001',
                'password_hash' => $password,
                'role_aktif' => Role::User,
                'status' => UserStatus::Aktif,
                'email_verified_at' => now(),
                'email_kampus' => true,
                'email_kampus_domain' => 'kampus.ac.id',
            ],
        );

        $provider = User::query()->updateOrCreate(
            ['email' => 'demo.penyedia@kampus.ac.id'],
            [
                'nama' => 'Budi Demo',
                'no_whatsapp' => '081200000002',
                'password_hash' => $password,
                'role_aktif' => Role::Jasa,
                'status' => UserStatus::Aktif,
                'punya_peran_penyedia' => true,
                'email_verified_at' => now(),
                'email_kampus' => true,
                'email_kampus_domain' => 'kampus.ac.id',
            ],
        );

        PenyediaProfil::query()->updateOrCreate(
            ['user_id' => $provider->id],
            [
                'nama_tampilan' => 'Budi Print & Design',
                'bio' => 'Melayani jilid, cetak, dan desain cepat di sekitar kampus.',
                'rating_rata' => 4.8,
                'jumlah_selesai' => 12,
                'jumlah_ulasan' => 5,
                'skor_keandalan' => 100,
                'status_verifikasi' => VerificationStatus::Terverifikasi,
                'mode_libur' => false,
            ],
        );

        $category = Kategori::query()->first() ?? Kategori::create(['nama' => 'Jilid & Cetak', 'urutan' => 1]);

        $service = Jasa::query()->updateOrCreate(
            ['penyedia_id' => $provider->id, 'judul' => 'Jilid Cepat Rapi'],
            [
                'kategori_id' => $category->id,
                'deskripsi' => 'Jasa jilid dokumen, skripsi, dan cetak warna dengan pengerjaan cepat dan rapi.',
                'harga' => 15000,
                'satuan' => 'per_proyek',
                'durasi_menit' => 60,
                'status' => ServiceStatus::Aktif,
                'harga_termasuk_biaya' => true,
            ],
        );

        JasaFoto::query()->firstOrCreate(
            ['jasa_id' => $service->id, 'urutan' => 0],
            ['path' => 'services/demo/foto.jpg'],
        );

        foreach (range(1, 7) as $day) {
            JadwalJasa::query()->firstOrCreate(
                ['jasa_id' => $service->id, 'hari' => $day, 'jam_mulai' => '08:00:00'],
                ['jam_selesai' => '17:00:00', 'kuota' => 10],
            );
        }

        $zone = ZonaLayanan::query()->first();

        if ($zone !== null) {
            $point = TitikTemu::query()->where('zona_id', $zone->id)->first();

            if ($point !== null) {
                JasaArea::query()->firstOrCreate(
                    ['jasa_id' => $service->id, 'zona_id' => $zone->id, 'titik_temu_id' => $point->id],
                );
            }
        }

        Portofolio::query()->firstOrCreate(
            ['penyedia_id' => $provider->id, 'judul' => 'Contoh Jilid Skripsi'],
            [
                'deskripsi' => 'Hasil jilid skripsi dengan cover hard.',
                'foto' => 'portfolio/demo/jilid.jpg',
                'urutan' => 0,
            ],
        );

        $this->command?->info('Akun demo dibuat: '.$buyer->email.' dan '.$provider->email.' (kata sandi: '.$password.').');
    }
}
