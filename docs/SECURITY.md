# Kontrol Keamanan (SECURITY)

Rujukan: OWASP ASVS 4.0, OWASP Top 10, OWASP Top 10 for LLM Applications, UU PDP No. 27/2022, PCI DSS SAQ A.

Setiap kontrol dipetakan ke implementasi dan tes otomatis. Status diperbarui seiring fase.

## 1. Autentikasi dan Sesi

| Kontrol | Implementasi | Tes |
|---|---|---|
| Hash kata sandi Argon2id/bcrypt cost ≥ 12 (NFR-06) | `config/hashing.php`, `App\Models\User` casts | `tests/Feature/Auth/PasswordHashingTest.php` |
| Kebijakan kata sandi ≥ 10 karakter, tolak kata sandi bocor (FR-A01) | `App\Rules\StrongPassword`, Form Request registrasi | `tests/Feature/Auth/RegistrationTest.php` |
| OTP 6 digit, 5 menit, sekali pakai, ter-hash, dibatasi percobaan | `App\Services\OtpService`, tabel `otp_codes` | `tests/Feature/Auth/OtpTest.php` |
| Reset kata sandi 30 menit, sekali pakai | `App\Services\PasswordResetService` | `tests/Feature/Auth/PasswordResetTest.php` |
| Rate limit login 5/15 menit per akun dan IP (FR-A07, NFR-09) | `AppServiceProvider::configureRateLimiting` | `tests/Security/LoginBruteForceTest.php` |
| Pesan galat generik, anti user enumeration | `AuthController`, `RegistrationService` | `tests/Security/UserEnumerationTest.php` |
| Sesi idle 30 menit (FR-A03) | `EnforceIdleTimeout` middleware | `tests/Feature/Auth/IdleTimeoutTest.php` |
| Perangkat aktif & logout semua (FR-A09) | `DeviceController` | `tests/Feature/Auth/DevicesTest.php` |
| Verifikasi ulang ubah rekening (FR-A10) | `BankAccountService` + OTP + konfirmasi admin | `tests/Feature/Verification/BankAccountChangeTest.php` |

## 2. Otorisasi

| Kontrol | Implementasi | Tes |
|---|---|---|
| RBAC deny-by-default setiap endpoint (NFR-08) | `EnsureRole`, `EnsureAccountActive`, Policy per model | `tests/Security/RouteAuthorizationTest.php` |
| Cegah IDOR/BOLA | Query selalu di-scope ke pemilik; route binding `public_id` | `tests/Security/IdorTest.php` |
| Cegah mass assignment | `$fillable` ketat; field sensitif tidak fillable; `preventSilentlyDiscardingAttributes` | `tests/Security/MassAssignmentTest.php` |
| Larangan memesan jasa sendiri (BR-11) | `CreateOrder` action | `tests/Feature/Order/SelfOrderTest.php` |
| KTM hanya admin verifikator (NFR-15) | `VerificationPolicy`, signed URL khusus admin | `tests/Security/KtmAccessTest.php` |
| Banding oleh admin berbeda (FR-M08) | `AppealService` | `tests/Feature/Compliance/AppealTest.php` |

## 3. Input, Injeksi, dan Output

| Kontrol | Implementasi | Tes |
|---|---|---|
| Validasi seluruh input di Form Request | `app/Http/Requests` | `tests/Feature/*` |
| Query berparameter, tanpa `DB::raw` dengan input pengguna | Eloquent/Query Builder; audit grep di CI | `tests/Security/SqlInjectionTest.php` |
| Sanitasi XSS pada teks bebas | `App\Support\TextSanitizer` | `tests/Security/XssTest.php` |
| CORS ketat | `config/cors.php` | `tests/Security/CorsTest.php` |
| Header keamanan | `SecurityHeaders` middleware | `tests/Feature/SecurityHeadersTest.php` |
| Paksa HTTPS (NFR-07) | `ForceHttps` middleware | `tests/Security/HttpsRedirectTest.php` |
| Galat tanpa stack trace | `bootstrap/app.php` renderer | `tests/Feature/SecurityHeadersTest.php` |
| Anti SSRF / open redirect | Tidak ada fetch URL pengguna; whitelist redirect | `tests/Security/SsrfTest.php` |
| Race condition & double spend (NFR-20) | DB transaction + `lockForUpdate` + idempotency key | `tests/Feature/Payment/ConcurrencyTest.php` |

## 4. Berkas Unggahan (NFR-10)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Validasi MIME sebenarnya & ukuran | `App\Rules\SecureImage`, Form Request | `tests/Security/UploadValidationTest.php` |
| Re-encode gambar (hapus EXIF) | `App\Services\ImageProcessor` | `tests/Security/UploadValidationTest.php` |
| Nama berkas acak, disk privat, signed URL | `App\Services\FileStorageService` | `tests/Security/SignedUrlTest.php` |

## 5. Data Sensitif & Privasi (UU PDP)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Enkripsi `nomor` rekening, `no_whatsapp`, path KTM | `encrypted` casts | `tests/Security/EncryptionAtRestTest.php` |
| Log tanpa PII/token | `AuditLogger` masking; `App\Support\LogMasker` | `tests/Security/LogMaskingTest.php` |
| Retensi: AI 90 hari, akun tidak aktif 2 tahun, hapus akun = anonimisasi | Job retensi terjadwal | `tests/Feature/Retention/RetentionTest.php` |
| Tidak menyimpan kartu/CVV (NFR-12) | Hanya referensi gateway | `tests/Security/NoCardDataTest.php` |
| Kunci API dari env/secret manager (NFR-13) | `config/services.php`, `.env.example` tanpa rahasia | pemeriksaan CI |

## 6. Pembayaran & Webhook (NFR-11)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Verifikasi tanda tangan constant-time | `App\Services\Payment\WebhookVerifier` (`hash_equals`) | `tests/Security/WebhookSignatureTest.php` |
| Tolak cap waktu > 5 menit | `WebhookVerifier` | `tests/Security/WebhookSignatureTest.php` |
| Simpan muatan mentah termasuk yang tidak sah | `gateway_callback_log` | `tests/Feature/Payment/WebhookTest.php` |
| Idempotensi webhook & transaksi | `idempotency_key`, status guard | `tests/Feature/Payment/IdempotencyTest.php` |
| Status hanya dari webhook/polling tervalidasi | `PaymentService` | `tests/Feature/Payment/StatusSourceTest.php` |

## 7. Keamanan AI (OWASP LLM Top 10)

| Kontrol | Implementasi | Tes |
|---|---|---|
| Pemisahan instruksi sistem vs masukan pengguna | `PromptBuilder` | `tests/Security/PromptInjectionTest.php` |
| 30 prompt serangan ditolak/dinetralkan (NFR-30) | `GuardrailService` + fixture | `tests/Feature/Ai/AttackPromptsTest.php` |
| Penyamaran PII sebelum kirim ke model (FR-N20) | `PiiMasker` | `tests/Unit/Ai/PiiMaskerTest.php` |
| Konteks hanya milik pengguna login (FR-N05) | `ContextResolver` | `tests/Security/AiContextIsolationTest.php` |
| Guardrail keluaran: tanpa janji refund/nominal/tanggal (FR-N07) | `GuardrailService` | `tests/Feature/Ai/GuardrailTest.php` |
| Kuota, potong konteks, timeout 8 detik | `AiOrchestrator` | `tests/Feature/Ai/QuotaAndTimeoutTest.php` |
| Rujukan hanya artikel terbit & ditinjau (BR-25) | `ArticleRetriever` | `tests/Feature/Ai/DraftArticleTest.php` |

## 8. Audit & Dependensi

| Kontrol | Implementasi | Tes |
|---|---|---|
| Audit append-only (FR-K12, NFR-25) | `audit_log` + rule PostgreSQL + model guard | `tests/Feature/AuditLogTest.php` |
| `composer audit` bersih | CI | `.github/workflows/ci.yml` |
| Versi terkunci | `composer.lock` | CI |
