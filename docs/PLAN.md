# Rencana Pembangunan Backend KampusJasa

Sumber kebenaran: `docs/SRS-KampusJasa-v1_2.pdf` (SRS-KJ-003 v1.2).
Dokumen ini memetakan modul SRS ke fase kerja dan struktur direktori yang dipakai.

## Pemetaan Modul ke Fase

| Fase | Modul SRS | Cakupan utama | Kebutuhan kunci |
|------|-----------|---------------|-----------------|
| 1 | Fondasi | Laravel API-only, config, enum status, middleware keamanan, audit log, error handler, CI, dokumentasi | NFR-07, NFR-23, NFR-25 |
| 2 | A + M dasar | Registrasi + OTP, login/logout/refresh, reset sandi, profil, peran ganda, perangkat aktif, versi & persetujuan S&K | FR-A01..A10, FR-M01..M04, FR-M11 |
| 3 | B + K sebagian | Unggah KTM/selfie, antrean verifikasi, keputusan admin, badge, tangguh/blokir akun, rekening & pencocokan nama, kategori, zona, titik temu | FR-B01..B10, FR-K04, FR-K05 |
| 4 | C + D | CRUD jasa, opsi, area layanan, jadwal & kuota, mode libur, portofolio, validasi layanan terlarang, pencarian/filter/urut/favorit/profil publik | FR-C01..C10, FR-D01..D10, BR-10 |
| 5 | E + F | Permintaan & penawaran, pembuatan pesanan, mesin status, kode 6 karakter, job otomatis (auto-tolak, auto-batal, auto-tutup, pengingat) | FR-E01..E09, FR-F01..F14, BR-01, BR-07, BR-11 |
| 6 | G | Abstraksi gateway (sandbox + adapter kedua), transaksi, webhook bertanda tangan, escrow, komisi/MDR, refund, saldo & mutasi, payout, rekonsiliasi, kuitansi, chargeback, mode darurat | FR-G01..G18, BR-03..BR-09, BR-16, NFR-11, NFR-20, NFR-22 |
| 7 | H + I | Chat per pesanan, deteksi transaksi luar platform, notifikasi in-app/email/WA, preferensi, ulasan & balasan, moderasi | FR-H01..H09, FR-I01..I08, BR-12, BR-15 |
| 8 | J + M lanjutan | Sengketa & bukti, keputusan admin, refund via gateway, sanksi bertingkat, banding admin berbeda, pelanggaran | FR-J01..J09, FR-M05..M13, BR-13, BR-14, BR-19, BR-20 |
| 9 | N | AI CS: pipeline RAG, guardrail, PII masking, eskalasi tiket, knowledge base berversi, prompt berversi, kuota & biaya, evaluasi 100+30 | FR-N01..N20, BR-21..BR-28, NFR-28..NFR-36 |
| 10 | K + L | Dashboard, moderasi, laporan CSV/PDF, voucher, pengumuman, konten statis, status layanan, ekspor penyedia | FR-K01..K16, FR-L01..L06, BR-17 |
| 11 | Pengerasan | Audit keamanan akhir, seluruh tes hijau, cakupan ≥60%, composer audit, OpenAPI, SECURITY/TRACEABILITY/DECISIONS lengkap | NFR-24, NFR-29, NFR-30 |

## Struktur Direktori

```
app/
  Actions/            # satu aksi bisnis = satu kelas (CreateOrder, ReleaseEscrow, ...)
  Console/Commands/   # perintah artisan (ai:evaluate, dll)
  Contracts/          # PaymentGatewayInterface, LlmProviderInterface
  Enums/              # semua status & tipe (PHP enum backed string)
  Events/             # event domain
  Exceptions/         # exception domain + renderer API
  Http/
    Controllers/Api/  # controller tipis (Auth, Catalog, Order, Payment, ...)
    Controllers/Api/Admin/
    Middleware/       # SecurityHeaders, ForceHttps, EnsureRole, EnsureTermsAccepted,
                      # IdempotencyKey, SessionIdleTimeout
    Requests/         # Form Request per aksi
    Resources/        # API Resource per entitas
  Jobs/               # job asinkron & terjadwal (idempotent)
  Listeners/
  Models/             # Eloquent, nama tabel Indonesia
  Policies/           # otorisasi per entitas
  Providers/
  Services/
    Payment/          # SandboxGatewayAdapter, MockGatewayAdapter, GatewayManager
    Llm/              # FakeLlmAdapter, HttpLlmAdapter, LlmManager
    Ai/               # PiiMasker, IntentClassifier, Retrieval, Guardrail, Orchestrator
    Escrow/           # EscrowService, LedgerService
    Notification/     # channel adapters (mail, wa, in-app)
  Support/            # Money, Clock, ApiResponse, PublicId
config/
  kampusjasa.php      # seluruh nilai default yang dapat diubah admin
database/
  migrations/         # seluruh tabel Bab 8 + tabel pendukung
  seeders/            # ProductionSeeder & DemoSeeder
  factories/
docs/
  SRS-KampusJasa-v1_2.pdf
  PLAN.md  DECISIONS.md  TRACEABILITY.md  SECURITY.md  API.md
routes/
  api.php             # publik, user, jasa, admin
  console.php         # scheduler
tests/
  Unit/               # biaya, komisi, MDR, matriks pembatalan, guardrail
  Feature/            # alur pesanan, pembayaran, escrow, refund, sengketa
  Security/           # IDOR, mass assignment, webhook palsu, prompt injection
  load/               # skrip k6
```

## Prinsip Implementasi

1. Uang = `bigInteger` rupiah tanpa desimal (NFR-27). Tidak ada float untuk uang.
2. Waktu disimpan UTC, disajikan ISO 8601 dengan offset `Asia/Jakarta`.
3. Setiap perubahan status pesanan menulis satu baris `status_pesanan_log`.
4. Semua operasi saldo/escrow memakai transaksi DB + `lockForUpdate()` + idempotency key.
5. Controller tipis; logika di `Actions`/`Services`; validasi di `FormRequest`; otorisasi di `Policy`.
6. Deny-by-default: setiap route punya middleware peran + policy; resource selalu di-scope ke pemilik.
7. Semua nilai yang dapat berubah (komisi, MDR, kuota AI, retensi, payout) disimpan di tabel `pengaturan` dengan default dari `config/kampusjasa.php`.
