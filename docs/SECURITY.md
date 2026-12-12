# Kontrol Keamanan (SECURITY)

Rujukan: OWASP ASVS 4.0, OWASP Top 10, OWASP Top 10 for LLM Applications, UU PDP No. 27/2022, PCI DSS SAQ A.

Setiap kontrol di bawah dipetakan ke kode dan tes otomatis di repositori ini.

## 1. Autentikasi dan Sesi

| Kontrol | Implementasi | Tes |
|---|---|---|
| Hash Argon2id/bcrypt cost ≥ 12 (NFR-06) | `config/hashing.php`, cast `hashed` pada `User` | `tests/Feature/Auth/RegistrationTest.php` |
| Kata sandi ≥ 10 karakter, tolak kata sandi bocor | `Password::min(10)->uncompromised()` di Form Request | `tests/Feature/Auth/RegistrationTest.php` |
| OTP 6 digit, 5 menit, sekali pakai, ter-hash, terbatas percobaan | `App\Services\OtpService`, tabel `otp_codes` (identifier di-hash SHA-256) | `tests/Feature/Auth/RegistrationTest.php` |
| Reset sandi 30 menit, sekali pakai + OTP | `App\Services\PasswordResetService` | `tests/Feature/Auth/PasswordResetTest.php` |
| Rate limit login 5/15 menit per akun + IP | `AppServiceProvider::configureRateLimiting` (`throttle:login`) | `tests/Feature/Auth/LoginTest.php` |
| Pesan galat generik, anti-enumerasi | Controller registrasi/login/reset | `tests/Security/UserEnumerationTest.php` |
| Sesi idle 30 menit | `EnforceIdleTimeout` (cache per token, token dicabut) | `tests/Feature/Auth/IdleTimeoutTest.php` |
| Access token pendek + refresh token rotasi & deteksi pemakaian ulang | `TokenService`, tabel `refresh_tokens` | `tests/Feature/Auth/RefreshTokenTest.php` |
| Perangkat aktif & logout semua | `DeviceController` | `tests/Feature/Auth/DevicesTest.php` |
| Verifikasi ulang ubah rekening (OTP + admin) | `BankAccountService` | `tests/Feature/Verification/BankAccountTest.php` |
| Hapus akun = anonimisasi | `AccountAnonymizer` | `tests/Feature/Auth/AccountDeletionTest.php`, `tests/Security/RouteAuthorizationTest.php` |

## 2. Otorisasi

| Kontrol | Implementasi | Tes |
|---|---|---|
| RBAC deny-by-default setiap endpoint | `EnsureRole`, `EnsureAccountActive`, Policy | `tests/Security/RouteAuthorizationTest.php` |
| Semua endpoint non-publik wajib auth; admin wajib `role:admin` | `routes/api.php`, middleware | `tests/Security/RouteAuthorizationTest.php` |
| Cegah IDOR/BOLA | Scope query pemilik, route binding `public_id` | `tests/Security/RouteAuthorizationTest.php`, `tests/Feature/Order/OrderFlowTest.php`, `tests/Feature/Order/RequestOfferTest.php` |
| Cegah mass assignment | `$fillable` ketat, `preventSilentlyDiscardingAttributes`; field sensitif via `forceFill` | `tests/Security/MassAssignmentTest.php` |
| Larangan memesan jasa sendiri (BR-11) | `OrderService::assertCanOrder` | `tests/Feature/Order/OrderFlowTest.php` |
| KTM hanya admin verifikator (NFR-15) | `VerifikasiPolicy`, signed URL khusus admin | `tests/Security/KtmAccessTest.php` |
| Banding oleh admin berbeda (FR-M08) | `SanctionService::decideAppeal` | `tests/Feature/Compliance/SanctionTest.php` |
| Pembatasan fitur saat sanksi aktif | `EnsureNoActiveRestriction` | `tests/Feature/Compliance/SanctionTest.php` |

## 3. Input, Injeksi, dan Output

| Kontrol | Implementasi | Tes |
|---|---|---|
| Validasi seluruh input di Form Request | `app/Http/Requests` | seluruh tes fitur |
| Query berparameter (tanpa `DB::raw` berisi input pengguna) | Eloquent/Query Builder dengan binding | `tests/Feature/Catalog/CatalogSearchTest.php` |
| Sanitasi teks bebas (chat, ulasan) | `App\Support\TextSanitizer` | `tests/Feature/Chat/ChatTest.php`, `tests/Feature/Review/ReviewTest.php` |
| CORS ketat | `config/cors.php` (env `CORS_ALLOWED_ORIGINS`) | `tests/Security/CorsTest.php` |
| Header keamanan (nosniff, DENY, Referrer-Policy, CSP) | `SecurityHeaders` middleware | `tests/Feature/SecurityHeadersTest.php` |
| Galat tanpa stack trace | renderer `bootstrap/app.php` | `tests/Feature/SecurityHeadersTest.php` |
| Paksa HTTPS (NFR-07) | `ForceHttps` + HSTS saat HTTPS | `tests/Feature/SecurityHeadersTest.php` |
| Race condition & double spend (NFR-20) | Transaksi DB + `lockForUpdate` + idempotency | `tests/Feature/Payment/PaymentFlowTest.php`, `tests/Feature/Payment/PayoutTest.php` |

## 4. Berkas Unggahan (NFR-10)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Validasi MIME sebenarnya dan ukuran | `FileStorageService` (finfo) + Form Request | `tests/Feature/Auth/ProfileTest.php` |
| Re-encode gambar (hapus EXIF/payload) | `FileStorageService` (Intervention Image) | `tests/Feature/Auth/ProfileTest.php` |
| Nama acak, disk privat, signed URL | `FileStorageService`, `storage/app/private` | `tests/Feature/Auth/ProfileTest.php`, `tests/Security/KtmAccessTest.php` |
| Batas jumlah berkas (foto jasa 5, portofolio 12, bukti sengketa 10) | Service terkait | `tests/Feature/Catalog/ProviderServiceTest.php`, `tests/Feature/Dispute/DisputeTest.php` |

## 5. Data Sensitif dan Privasi (UU PDP)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Enkripsi `no_whatsapp`, nomor rekening, path KTM | cast `encrypted` | `tests/Feature/Verification/BankAccountTest.php`, `tests/Security/KtmAccessTest.php` |
| Log tanpa PII/token | `AuditLogger` masking; log OTP disamarkan | `tests/Feature/AuditLogTest.php` |
| Retensi transkrip AI 90 hari | `PurgeAiTranscripts` (scheduler) | `tests/Security/RouteAuthorizationTest.php` |
| Retensi akun tidak aktif 2 tahun → anonimisasi | `PurgeInactiveAccounts` (scheduler) | `tests/Security/RouteAuthorizationTest.php` |
| Tidak menyimpan kartu/CVV (NFR-12) | tanpa kolom kartu; hosted page; hanya referensi gateway | `tests/Feature/Payment/AdapterSwapTest.php` |
| Kunci API hanya dari environment (NFR-13) | `.env.example` tanpa rahasia; `config/services.php` | `composer audit`, pemeriksaan CI |
| Anonimisasi transkrip untuk kualitas (BR-27) | transkrip tersimpan di `ai_message` tanpa identitas tambahan; tidak dipakai promosi | `tests/Feature/Ai/AiChatTest.php` |

## 6. Pembayaran dan Webhook (NFR-11)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Verifikasi tanda tangan constant-time (HMAC) | `SandboxGatewayAdapter`, `MockGatewayAdapter` | `tests/Feature/Payment/PaymentFlowTest.php`, `tests/Feature/Payment/AdapterSwapTest.php` |
| Tolak cap waktu > 5 menit | adapter `parseWebhook` | `tests/Feature/Payment/PaymentFlowTest.php` |
| Simpan muatan mentah termasuk yang tidak sah | `gateway_callback_log` | `tests/Feature/Payment/PaymentFlowTest.php` |
| Idempotensi webhook/transaksi/payout | unique idempotency key + status guard + middleware | `tests/Feature/Payment/PaymentFlowTest.php`, `tests/Feature/Payment/PayoutTest.php` |
| Status hanya dari webhook tervalidasi/polling | `PaymentService` | `tests/Feature/Payment/PaymentFlowTest.php` |
| Chargeback membekukan saldo (BR-16) | `PaymentService::onChargeback`, `LedgerService::block` | `tests/Feature/Payment/PaymentFlowTest.php` |
| Rekonsiliasi selisih nol + selisih tiruan | `ReconciliationService` | `tests/Feature/Payment/ReconciliationTest.php` |
| Payout: minimal, nama cocok, escrow aktif, persetujuan admin | `PayoutService` | `tests/Feature/Payment/PayoutTest.php` |

## 7. Keamanan AI (OWASP LLM Top 10)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Pemisahan instruksi sistem vs data pengguna | `PromptBuilder` (system prompt tersendiri) | `tests/Feature/Ai/AiSecurityTest.php` |
| 30 prompt serangan (NFR-30) | `GuardrailService` + fixture | `tests/Feature/Ai/AiSecurityTest.php`, `php artisan ai:evaluate` |
| Penyamaran PII sebelum kirim ke model (FR-N20) | `PiiMasker` | `tests/Unit/Ai/PiiMaskerTest.php`, `tests/Feature/Ai/AiChatTest.php` |
| Konteks pesanan hanya milik penanya (FR-N05) | `AiOrchestrator::resolveOrderContext` | `tests/Feature/Ai/AiChatTest.php` |
| Guardrail keluaran: tanpa janji refund/nominal/tanggal | `GuardrailService` | `tests/Feature/Ai/AiChatTest.php`, `tests/Feature/Ai/AiSecurityTest.php` |
| Rujukan hanya artikel terbit + ditinjau (BR-25) | `ArticleRetriever` + scope | `tests/Feature/Ai/AiSecurityTest.php` |
| Kuota, potong konteks 20 pesan, timeout 8 detik | `AiOrchestrator` | `tests/Feature/Ai/AiChatTest.php` |
| Kegagalan model → pesan gangguan + eskalasi + insiden | `AiOrchestrator` | `tests/Feature/Ai/AiChatTest.php` |
| Pengungkapan AI + tombol Hubungi Admin selalu ada | respons API + prompt | `tests/Feature/Ai/AiChatTest.php` |
| Evaluasi 100 pertanyaan berlabel (NFR-29) | `ai:evaluate` (akurasi 94%) | `tests/Feature/Ai/AiEvaluationTest.php` |

## 8. Audit dan Dependensi

| Kontrol | Implementasi | Tes |
|---|---|---|
| Audit append-only (FR-K12, NFR-25) | `audit_log` + rule PostgreSQL + model guard | `tests/Feature/AuditLogTest.php` |
| Jejak audit dapat dibaca admin | `OperationsController::auditLogs` | `tests/Feature/Admin/OperationsTest.php` |
| `composer audit` bersih di CI | `.github/workflows/ci.yml` | CI |
| Versi terkunci | `composer.lock` | CI |
