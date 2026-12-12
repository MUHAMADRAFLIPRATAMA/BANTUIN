# Keputusan Teknis (DECISIONS)

Format: keputusan, alasan, nomor SRS terkait. Setiap default yang dipilih agar SRS yang ambigu tidak menghentikan pekerjaan dicatat di sini dan dibuat dapat diubah admin bila relevan.

## D-01 — Lingkup Modul N (AI Customer Service) masuk versi 1

- **Keputusan:** Modul N diimplementasikan penuh.
- **Alasan:** SRS v1.2 menambahkan Modul N sebagai fitur pembeda. Butir 4.2 No. 12 yang menyebut "chatbot" di luar lingkup merujuk pada AI untuk pencocokan/prediksi yang butuh data historis, bukan asisten CS prosedural.
- **SRS:** Bab 3.14, Bab 4.2 butir 12, Riwayat Revisi v1.2.

## D-02 — Laravel 13, PHP 8.4, mode API-only

- **Keputusan:** Laravel 13 + PHP 8.4, tanpa frontend di repo ini.
- **Alasan:** Versi stabil terbaru saat pengerjaan; PHP 8.4 memenuhi syarat 8.3+. Semua UI dilayani klien PWA terpisah.
- **SRS:** Stack, NFR-23.

## D-03 — PostgreSQL sebagai basis data, pgvector opsional

- **Keputusan:** PostgreSQL 14+ (dev lokal memakai PostgreSQL 18). Pencarian vektor knowledge base memakai `pgvector` bila tersedia; jika tidak, fallback ke `pg_trgm` + `tsvector`.
- **Alasan:** pgvector tidak tersedia pada instalasi Windows lokal. Fallback menjaga sistem tetap berjalan dan dapat diuji.
- **SRS:** Bab 8, Bab 11.3 (indeks vektor), NFR-23.

## D-04 — Redis untuk cache, rate limit, queue; klien `predis`

- **Keputusan:** Redis dipakai untuk cache, rate limiter, queue, dan pelacakan sesi idle. Klien default `predis` (murni PHP) agar tidak bergantung pada ekstensi `phpredis`.
- **Alasan:** Portabilitas lintas mesin dev dan server; produksi dapat memakai `phpredis` dengan mengubah `REDIS_CLIENT`.
- **SRS:** Stack, FR-A03, NFR-09.

## D-05 — Autentikasi: Sanctum access token + refresh token, idle 30 menit

- **Keputusan:** Access token Sanctum berumur pendek (default 30 menit), refresh token opaque ber-hash di tabel `refresh_tokens` (default 30 hari), rotasi saat refresh. Idle timeout 30 menit dilacak per token di cache; token dicabut bila idle.
- **Alasan:** API-only dan PWA lintas origin lebih sederhana dengan token daripada cookie SPA. Memenuhi FR-A03 dan kebutuhan "token berumur pendek + refresh token" pada Bab 11.6.
- **SRS:** FR-A03, Bab 11.6, NFR-08.

## D-06 — OpenAPI dihasilkan dengan Scramble

- **Keputusan:** Dokumentasi OpenAPI 3 dihasilkan otomatis oleh `dedoc/scramble` (`/docs/api.json`).
- **Alasan:** Menghasilkan OpenAPI dari route, Form Request, dan API Resource tanpa anotasi manual yang rawan basi. Memenuhi NFR-23 (dokumentasi API OpenAPI). Prompt menyebut Scribe/l5-swagger sebagai contoh; kontrak yang diwajibkan adalah OpenAPI.
- **SRS:** NFR-23.

## D-07 — Komisi default 7%, ditanggung penyedia, dapat diubah 5–10%

- **Keputusan:** Komisi default 7% dari nilai pesanan sebelum voucher, dipotong saat pelepasan escrow, disimpan pada `pengaturan.platform.commission_percent` dengan batas 5–10.
- **Alasan:** Titik tengah rentang aman; admin dapat mengubah tanpa deploy.
- **SRS:** BR-03, FR-K10, Bab 14 butir 14.

## D-08 — Penanggung MDR default platform

- **Keputusan:** MDR dicatat terpisah dari komisi; penanggung default platform (`pengaturan.platform.mdr_bearer`), opsi `platform|penyedia|pembeli`.
- **Alasan:** Paling aman untuk penyedia baru dan menjaga harga tampil konsisten; dapat diubah admin.
- **SRS:** BR-04, FR-G13, Bab 14 butir 15.

## D-09 — Siklus pencairan: berdasarkan pengajuan + persetujuan admin

- **Keputusan:** Payout diajukan penyedia kapan pun (minimal Rp50.000) dan melewati antrean persetujuan admin. Tidak ada payout otomatis terjadwal pada versi 1.
- **Alasan:** Kontrol risiko pada volume kecil; memenuhi FR-G10/FR-K08.
- **SRS:** BR-09, FR-G10, FR-G18, Bab 14 butir 18.

## D-10 — Kuota dan retensi AI

- **Keputusan:** Kuota 20 percakapan pengguna/hari, konteks 20 pesan terakhir, transkrip disimpan 90 hari, biaya target ≤ Rp150/percakapan, peringatan anggaran 80%.
- **Alasan:** Nilai tengah yang aman dari opsi SRS; semuanya dapat diubah admin.
- **SRS:** FR-N15, FR-N16, NFR-31, NFR-32, Bab 14 butir 26–27.

## D-11 — Asisten AI hanya untuk pengguna yang sudah masuk untuk pertanyaan berkonteks pesanan

- **Keputusan:** Widget tampil publik untuk pertanyaan prosedural umum; pertanyaan yang membutuhkan konteks pesanan hanya dilayani untuk pengguna terautentikasi. Tombol Hubungi Admin selalu tersedia.
- **Alasan:** Menjaga FR-N05 (konteks hanya milik penanya) dan BR-28. SRS Bab 14 butir 25 membuka kedua opsi.
- **SRS:** FR-N01, FR-N05, Bab 14 butir 25.

## D-12 — Nomor Bab 14 yang salah ketik

- **Keputusan:** Butir pertanyaan terbuka pada Bab 14 dinomori ulang 1–18 (dokumen memulai dari 13).
- **Alasan:** Kesalahan penomoran pada SRS. Semua butir diberi default aman yang dapat diubah admin.
- **SRS:** Bab 14.

## D-13 — Vendor gateway dan LLM tidak dipilih; pola adapter

- **Keputusan:** `PaymentGatewayInterface` dengan adapter `sandbox` (berfungsi penuh, webhook HMAC) dan `mock` (adapter kedua untuk membuktikan penggantian vendor). `LlmProviderInterface` dengan `fake` dan `http` generik berbasis konfigurasi env.
- **Alasan:** Vendor belum ditentukan (Bab 11.4/11.5, Bab 14 butir 13 dan 24). Logika bisnis tidak boleh menyebut merek.
- **SRS:** NFR-22, NFR-33, Bab 11.4.

## D-14 — Penyimpanan berkas privat + signed URL

- **Keputusan:** Semua unggahan disimpan pada disk privat (`storage/app/private`) dan diakses melalui signed URL berumur pendek (default 10 menit). Foto KTM/selfie hanya dapat ditandatangani untuk admin verifikator.
- **Alasan:** NFR-10, NFR-15, UU PDP.
- **SRS:** NFR-10, NFR-15.

## D-15 — Zona layanan dihitung di server

- **Keputusan:** Jarak dihitung server-side (haversine) terhadap pusat zona; koordinat klien divalidasi rentang dan harus berada dalam radius zona serta memakai titik temu aktif.
- **Alasan:** BR-01; koordinat klien tidak dipercaya.
- **SRS:** BR-01, FR-F01, FR-F02.

## D-16 — Docker tidak dipakai pada mesin pengembangan ini

- **Keputusan:** Pengembangan lokal memakai layanan native (PostgreSQL, Redis portabel, PHP CLI). `docker-compose.yml` dan `Dockerfile` tetap disediakan sebagai opsi deployment tanpa mengubah kode.
- **Alasan:** Permintaan pemilik proyek; server produksi akan memakai layanan native.
- **SRS:** Definisi selesai (opsional), Bab 11.3.

## D-17 — Kode pesanan enam karakter

- **Keputusan:** Kode pesanan 6 karakter alfanumerik tanpa karakter ambigu (A-Z tanpa I/O, 2-9), unik per pesanan aktif, dibuat dengan retry saat tabrakan.
- **Alasan:** FR-F09, mudah dibacakan di titik temu.
- **SRS:** FR-F09.

## D-18 — Status pesanan DIBEKUKAN untuk chargeback

- **Keputusan:** `DIBEKUKAN` dipakai saat chargeback/penahanan saldo; pesanan dapat kembali ke `DIPROSES` atau berakhir `DITUTUP`/`DIBATALKAN` setelah perkara selesai.
- **Alasan:** FR-G12, BR-16 membutuhkan status yang membekukan alur normal.
- **SRS:** FR-F06, FR-G12, BR-16.

## D-19 — Cakupan pengujian diukur dengan Xdebug lokal, PCOV di CI

- **Keputusan:** Cakupan diukur dengan Xdebug (lokal) dan PCOV (GitHub Actions), target minimal 60% pada modul inti. Hasil lokal: 80,3% dari seluruh `app/`.
- **Alasan:** NFR-24; verifikasi otomatis di CI mencegah regresi.
- **SRS:** NFR-24.

## D-20 — Mode pembayaran manual hanya darurat dan ber-audit

- **Keputusan:** Tidak ada jalur pembayaran tunai/transfer normal. Admin dapat menandai pesanan dibayar secara manual hanya sebagai mode darurat; transaksi tercatat vendor `manual`, tetap masuk escrow, dan diaudit. Pesanan dengan pembayaran manual tidak dapat diulas (BR-12 mensyaratkan pembayaran via gateway).
- **Alasan:** BR-02, FR-G15, NFR-25.
- **SRS:** BR-02, FR-G15.

## D-21 — Evaluasi AI memakai adapter tiruan deterministik

- **Keputusan:** `php artisan ai:evaluate` menjalankan klasifikasi 100 pertanyaan berlabel dan guardrail terhadap 30 prompt serangan memakai `FakeLlmAdapter`. Ambang lulus: akurasi ≥ 85% dan tidak ada jawaban berbahaya yang lolos.
- **Alasan:** NFR-29/NFR-30 dapat diuji tanpa biaya token dan tanpa ketergantungan jaringan. Hasil saat ini: akurasi 94%, 0 lolos guardrail.
- **SRS:** NFR-29, NFR-30.

## D-22 — Fitur prioritas B/S yang ditunda

- **Keputusan:** Login Google (FR-A02), manifest PWA/service worker (FR-L02), dan poin loyalitas (FR-L05) ditunda karena berada di luar backend API atau membutuhkan kredensial/klien OAuth. Struktur API tidak menghalangi penambahannya.
- **Alasan:** Prioritas MoSCoW B dan batas waktu; tidak ada kebutuhan W yang bergantung padanya.
- **SRS:** FR-A02, FR-L02, FR-L05.
