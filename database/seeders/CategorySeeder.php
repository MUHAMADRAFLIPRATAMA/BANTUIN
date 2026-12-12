<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nama' => 'Desain Grafis', 'ikon' => 'palette', 'urutan' => 1],
            ['nama' => 'Jilid & Cetak', 'ikon' => 'printer', 'urutan' => 2],
            ['nama' => 'Les Privat', 'ikon' => 'book-open', 'urutan' => 3],
            ['nama' => 'Fotografi & Video', 'ikon' => 'camera', 'urutan' => 4],
            ['nama' => 'Kebersihan & Laundry', 'ikon' => 'sparkles', 'urutan' => 5],
            ['nama' => 'Perbaikan & Servis', 'ikon' => 'wrench', 'urutan' => 6],
            ['nama' => 'Katering & Masakan', 'ikon' => 'utensils', 'urutan' => 7],
            ['nama' => 'Titip Barang', 'ikon' => 'package', 'urutan' => 8],
            ['nama' => 'Antar Jemput', 'ikon' => 'bike', 'urutan' => 9],
        ];

        foreach ($categories as $category) {
            Kategori::query()->updateOrCreate(
                ['nama' => $category['nama']],
                [
                    'ikon' => $category['ikon'],
                    'urutan' => $category['urutan'],
                    'aktif' => true,
                ],
            );
        }
    }
}
