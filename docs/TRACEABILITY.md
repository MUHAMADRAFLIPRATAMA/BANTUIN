# Matriks Ketertelusuran KampusJasa

Dihasilkan otomatis dari `docs/traceability.json` oleh `php artisan docs:traceability`.
Sumber: SRS-KJ-003 v1.2.

## Ringkasan

| Metrik | Nilai |
|---|---|
| Total kebutuhan fungsional (FR) | 162 |
| FR prioritas Wajib (W) | 117 |
| Aturan bisnis (BR) | 28 |
| Kebutuhan non-fungsional (NFR) | 36 |
| Status selesai | 188 |
| Status sebagian | 18 |
| Status belum | 17 |
| Status ditunda | 3 |

Catatan: SRS menyatakan 162 FR dengan 117 wajib. Hasil hitung ulang dari tabel Bab 3: 162 FR dengan 117 wajib. Tidak ada selisih.

## Kebutuhan Fungsional (FR)

| ID | Prioritas/Kategori | Ringkasan | Status | Implementasi | Tes |
|---|---|---|---|---|---|

| FR-A01 | W | Registrasi akun dengan nama, email, nomor WhatsApp, dan kata sandi, dilanjutkan verifikasi kode OTP enam digit yang berlaku 5 menit. User, Jasa | selesai | `app/Services/AuthService.php`<br>`app/Services/OtpService.php` | `tests/Feature/Auth/RegistrationTest.php` |
| FR-A02 | B | Login dengan akun Google sebagai alternatif registrasi manual. User, Jasa | ditunda | `app/Services/AuthService.php` | - |
| FR-A03 | W | Login dan logout dengan sesi yang berakhir otomatis setelah 30 menit tidak aktif. Semua | selesai | `app/Services/TokenService.php`<br>`app/Http/Middleware/EnforceIdleTimeout.php` | `tests/Feature/Auth/IdleTimeoutTest.php` |
| FR-A04 | W | Pemulihan kata sandi lewat tautan email atau OTP WhatsApp, tautan berlaku 30 menit dan hanya bisa dipakai sekali. Semua | selesai | `app/Services/PasswordResetService.php` | `tests/Feature/Auth/PasswordResetTest.php` |
| FR-A05 | W | Satu akun dapat mengaktifkan peran penyedia jasa tanpa membuat akun baru, dengan status peran yang tampil di profil. User | selesai | `app/Services/AuthService.php` | `tests/Feature/Auth/LoginTest.php` |
| FR-A06 | W | Ubah profil berupa nama, foto, bio singkat, dan nomor WhatsApp. Perubahan email harus lewat verifikasi ulang. Semua | selesai | `app/Http/Controllers/Api/ProfileController.php` | `tests/Feature/Auth/ProfileTest.php` |
| FR-A07 | W | Ubah kata sandi dengan konfirmasi kata sandi lama dan penguncian sementara setelah 5 percobaan gagal. Semua | selesai | `app/Providers/AppServiceProvider.php` | `tests/Feature/Auth/LoginTest.php` |
| FR-A08 | S | Hapus akun dengan penonaktifan permanen. Riwayat transaksi tetap disimpan dalam bentuk anonim untuk keperluan audit dan kewajiban hukum. Semua | selesai | `app/Services/AccountAnonymizer.php` | `tests/Feature/Auth/AccountDeletionTest.php` |
| FR-A09 | B | Daftar perangkat yang sedang aktif beserta tombol keluar dari semua perangkat. Semua | selesai | `app/Http/Controllers/Api/DeviceController.php` | `tests/Feature/Auth/DevicesTest.php` |
| FR-A10 | W | Verifikasi ulang identitas sebelum mengubah nomor rekening pencairan, berupa OTP ke nomor terdaftar dan konfirmasi admin. Jasa | selesai | `app/Services/BankAccountService.php` | `tests/Feature/Verification/BankAccountTest.php` |
| FR-B01 | W | Unggah foto KTM dan selfie untuk pengajuan verifikasi penyedia, dengan panduan pengambilan foto. Jasa | selesai | `app/Services/VerificationService.php` | `tests/Feature/Verification/VerificationTest.php` |
| FR-B02 | S | Validasi domain email kampus untuk memberi label Mahasiswa Terverifikasi pada akun. User, Jasa | selesai | `app/Support/EmailDomain.php` | `tests/Feature/Auth/RegistrationTest.php` |
| FR-B03 | W | Admin meninjau antrean verifikasi dan memberi keputusan setujui atau tolak dengan alasan wajib diisi. Admin | selesai | `app/Http/Controllers/Api/Admin/VerificationController.php` | `tests/Feature/Verification/VerificationTest.php` |
| FR-B04 | W | Badge status verifikasi tampil pada profil penyedia dan kartu jasa di hasil pencarian. Sistem | selesai | `app/Http/Resources/UserResource.php` | `tests/Feature/Verification/VerificationTest.php` |
| FR-B05 | W | Notifikasi hasil verifikasi dikirim ke penyedia melalui email dan notifikasi dalam aplikasi. Sistem | sebagian | `app/Services/VerificationService.php` | - |
| FR-B06 | W | Admin dapat menangguhkan atau memblokir akun dengan alasan, masa berlaku, dan nomor pelanggaran yang tercatat. Admin | selesai | `app/Services/UserModerationService.php` | `tests/Feature/Admin/UserModerationTest.php` |
| FR-B07 | S | Riwayat perubahan status akun, termasuk alasan dan admin yang memutuskan, dapat dilihat di panel admin. Admin | selesai | `app/Models/RiwayatStatusAkun.php` | `tests/Feature/Admin/UserModerationTest.php` |
| FR-B08 | W | Jasa tidak tayang di katalog sebelum penyedia lolos verifikasi. Sistem | belum | - | - |
| FR-B09 | W | Pencocokan nama pemilik rekening dengan nama identitas penyedia, dengan penanda manual dari admin bila nama berbeda karena alasan sah. Admin | selesai | `app/Services/IdentityMatcher.php` | `tests/Feature/Verification/BankAccountTest.php` |
| FR-B10 | S | Skor keandalan penyedia yang dihitung dari pesanan selesai, pembatalan oleh penyedia, keterlambatan, dan sengketa yang dimenangkan pembeli. Sistem | selesai | `app/Services/ReliabilityService.php` | `tests/Feature/Order/SupportFeaturesTest.php` |
| FR-C01 | W | Tambah, ubah, dan hapus jasa dengan judul, kategori, deskripsi, harga, satuan (per jam, per hari, per proyek), estimasi durasi, dan 1 sampai 5 foto. Jasa | selesai | `app/Services/ServiceManagementService.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C02 | S | Menambahkan opsi biaya tambahan pada jasa, misalnya biaya transportasi atau biaya bahan, dengan nominal terpisah. Jasa | selesai | `app/Models/JasaOpsi.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C03 | W | Mengatur area layanan dengan memilih zona dan titik temu yang dilayani. Jasa | selesai | `app/Models/JasaArea.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C04 | W | Mengatur jadwal ketersediaan mingguan berisi hari, jam mulai, jam selesai, dan kuota pesanan per hari. Jasa | selesai | `app/Models/JadwalJasa.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-C05 | W | Mengaktifkan mode libur atau sibuk yang menyembunyikan jasa dari hasil pencarian tanpa menghapus data. Jasa | selesai | `app/Services/ServiceManagementService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-C06 | S | Mengunggah portofolio hasil pekerjaan berupa foto dan deskripsi singkat, maksimal 12 item. Jasa | selesai | `app/Models/Portofolio.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C07 | S | Pratinjau jasa seperti yang dilihat pencari jasa sebelum jasa dipublikasikan. Jasa | selesai | `app/Http/Controllers/Api/ProviderServiceController.php` | - |
| FR-C08 | S | Halaman statistik jasa berisi jumlah dilihat, jumlah dipesan, tingkat penyelesaian, dan rating rata-rata. Jasa | selesai | `app/Services/ServiceManagementService.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C09 | W | Menonaktifkan atau mengarsipkan jasa tanpa menghapus riwayat pesanan yang terkait. Jasa | selesai | `app/Services/ServiceManagementService.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-C10 | W | Validasi otomatis terhadap daftar layanan terlarang saat jasa dibuat, diubah, atau dipublikasikan. Sistem | selesai | `app/Services/ForbiddenContentChecker.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-D01 | W | Pencarian kata kunci pada judul jasa, deskripsi, nama penyedia, dan nama kategori. User | selesai | `app/Services/ServiceCatalogService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D02 | W | Penyaringan hasil berdasarkan kategori, rentang harga, rating minimum, jarak dari titik temu, ketersediaan hari ini, dan status terverifikasi. User | selesai | `app/Services/ServiceCatalogService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D03 | W | Pengurutan hasil berdasarkan relevansi, harga terendah, rating tertinggi, jarak terdekat, dan paling banyak dipesan. User | selesai | `app/Services/ServiceCatalogService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D04 | W | Halaman detail jasa berisi galeri foto, harga, opsi tambahan, jadwal, ulasan, profil penyedia, dan tombol pesan. User | selesai | `app/Http/Resources/JasaDetailResource.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D05 | W | Daftar kategori satu tingkat dengan ikon dan jumlah jasa aktif di dalamnya. User | selesai | `app/Http/Controllers/Api/CatalogController.php` | `tests/Feature/Admin/CatalogAdminTest.php` |
| FR-D06 | S | Menyimpan jasa ke daftar favorit dan menampilkannya di halaman tersendiri. User | selesai | `app/Http/Controllers/Api/FavoritesController.php` | `tests/Feature/Catalog/FavoritesTest.php` |
| FR-D07 | S | Rekomendasi jasa terdekat berdasarkan titik temu yang dipilih pengguna. User | selesai | `app/Services/ServiceCatalogService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D08 | B | Saran kata kunci saat pengguna mengetik di kolom pencarian. User | selesai | `app/Services/ServiceCatalogService.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D09 | W | Halaman publik penyedia yang memuat profil, seluruh jasa aktif, portofolio, dan ulasan. User | selesai | `app/Http/Controllers/Api/PublicCatalogController.php` | `tests/Feature/Catalog/CatalogSearchTest.php` |
| FR-D10 | S | Penanda jasa yang harganya sudah termasuk biaya layanan platform, sehingga harga yang tampil sama dengan total yang dibayar. Sistem | selesai | `app/Http/Resources/JasaResource.php` | - |
| FR-E01 | W | Membuat permintaan jasa berisi judul, deskripsi kebutuhan, perkiraan anggaran, tenggat, lokasi dalam zona, dan foto pendukung. User | selesai | `app/Services/Requests/ServiceRequestService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E02 | W | Permintaan tampil kepada penyedia terverifikasi pada kategori terkait di zona layanan yang sama. Sistem | selesai | `app/Services/Requests/ServiceRequestService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E03 | W | Penyedia mengirim penawaran berisi harga, durasi pengerjaan, dan catatan, satu penawaran per penyedia per permintaan. Jasa | selesai | `app/Services/Requests/OfferService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E04 | W | User membandingkan penawaran yang masuk berdasarkan harga, rating, dan jumlah pesanan selesai, lalu menerima satu penawaran. User | selesai | `app/Http/Resources/PenawaranResource.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E05 | W | Penerimaan penawaran otomatis membuat pesanan dan menutup permintaan bagi penyedia lain. Sistem | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E06 | W | Permintaan kedaluwarsa otomatis pada tenggat yang ditetapkan dan penawaran yang belum diterima dinyatakan gugur. Sistem | selesai | `app/Jobs/ExpireServiceRequests.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-E07 | S | User menutup permintaan tanpa memilih penyedia, dengan alasan opsional. User | selesai | `app/Services/Requests/ServiceRequestService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E08 | S | Pembatasan maksimal 10 penawaran per permintaan untuk mencegah penawaran massal. Sistem | selesai | `app/Services/Requests/OfferService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-E09 | W | Validasi isi permintaan terhadap daftar layanan terlarang sebelum dipublikasikan ke penyedia. Sistem | selesai | `app/Services/Requests/ServiceRequestService.php` | `tests/Feature/Order/RequestOfferTest.php` |
| FR-F01 | W | Membuat pesanan dari halaman jasa dengan memilih tanggal, jam, titik temu atau alamat di dalam zona, catatan, dan foto referensi. User | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F02 | W | Validasi bentrok jadwal dan kuota harian penyedia sebelum pesanan disimpan. Sistem | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F03 | W | Penyedia menerima atau menolak pesanan dalam 15 menit. Lewat batas waktu, pesanan otomatis ditolak dan user diberi tahu. Jasa | selesai | `app/Jobs/AutoRejectUnconfirmedOrders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-F04 | W | Pembatalan pesanan oleh user atau penyedia dengan alasan wajib, mengikuti matriks pembatalan pada Bab 7.6. User, Jasa | selesai | `app/Services/Orders/CancellationPolicy.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F05 | S | Pengajuan perubahan jadwal yang harus disetujui kedua pihak sebelum berlaku. User, Jasa | selesai | `app/Services/RescheduleService.php` | `tests/Feature/Order/SupportFeaturesTest.php` |
| FR-F06 | W | Status pesanan berurutan: MENUNGGU_KONFIRMASI, MENUNGGU_BAYAR, DIPROSES, DIKERJAKAN, SELESAI, DITUTUP, ditambah DIBATALKAN, SENGKETA, dan DIBEKUKAN. Sistem | selesai | `app/Services/Orders/OrderStateMachine.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F07 | W | Riwayat pesanan dengan penyaringan status, peran, dan rentang tanggal. User, Jasa | selesai | `app/Http/Controllers/Api/OrderController.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F08 | W | Detail pesanan memuat linimasa status, transaksi pembayaran, percakapan, dan tombol aksi sesuai status berjalan. Semua | selesai | `app/Http/Resources/PesananDetailResource.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F09 | W | Kode pesanan enam karakter yang ditunjukkan user di titik temu untuk memulai pekerjaan. User, Jasa | selesai | `app/Services/Orders/OrderCodeGenerator.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F10 | W | Penyedia menandai pekerjaan dimulai dan selesai, dengan foto bukti wajib pada penandaan selesai. Jasa | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-F11 | W | User mengonfirmasi selesai, atau sistem menutup pesanan otomatis 3x24 jam setelah penyedia menandai selesai tanpa sanggahan. User, Sistem | selesai | `app/Jobs/AutoCloseCompletedOrders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-F12 | S | Pengingat otomatis H-1 dan 2 jam sebelum jadwal dikirim ke kedua pihak. Sistem | selesai | `app/Jobs/SendScheduleReminders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-F13 | W | Pembatalan otomatis bila pembayaran tidak berhasil dalam 60 menit setelah pesanan diterima penyedia. Sistem | selesai | `app/Jobs/AutoCancelUnpaidOrders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-F14 | S | Pemblokiran pembuatan pesanan baru bagi akun yang memiliki lebih dari dua pesanan tertunggak belum dibayar. Sistem | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| FR-G01 | W | Menampilkan metode pembayaran yang aktif pada gateway (virtual account bank, QRIS, e-wallet, kartu bila diaktifkan), dikonfigurasi admin tanpa mengubah kode. Sistem | selesai | `app/Contracts/PaymentGatewayInterface.php`<br>`app/Services/Payment/PaymentService.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-G02 | W | Membuat transaksi pembayaran melalui lapisan abstraksi gateway dengan idempotency key per pesanan, sehingga klik ulang tidak membuat transaksi ganda. Sistem | selesai | `app/Services/Payment/PaymentService.php`<br>`app/Http/Middleware/Idempotency.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G03 | W | Mengarahkan pembeli ke halaman pembayaran milik gateway (hosted page atau embedded), tanpa menyimpan data kartu di server platform. Sistem | selesai | `app/Services/Payment/Adapters/SandboxGatewayAdapter.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G04 | W | Menetapkan batas waktu pembayaran sesuai metode, misalnya 60 menit untuk virtual account dan QRIS, lalu membatalkan pesanan otomatis setelah kedaluwarsa. Sistem | selesai | `app/Jobs/AutoCancelUnpaidOrders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| FR-G05 | W | Menerima webhook gateway, memverifikasi tanda tangan atau token, menolak muatan yang tidak sah, dan menyimpan muatan mentah ke tabel log callback. Sistem | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G06 | W | Memproses webhook secara idempotent, sehingga kiriman ulang dengan referensi sama tidak mengubah saldo atau status dua kali. Sistem | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G07 | W | Memetakan status gateway ke status internal MENUNGGU, BERHASIL, KEDALUWARSA, GAGAL, dan DIKEMBALIKAN, lalu memperbarui status pesanan otomatis. Sistem | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G08 | W | Menahan dana pada escrow setelah status settlement diterima, dan menampilkan saldo tertahan kepada penyedia. Sistem | selesai | `app/Services/Escrow/EscrowService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G09 | W | Mengajukan pengembalian dana penuh atau sebagian melalui API refund gateway, dengan alasan, referensi pesanan, dan pelacakan status refund. Admin, Sistem | selesai | `app/Services/Payment/RefundService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G10 | W | Mencairkan saldo penyedia melalui API disbursement gateway ke rekening atas nama penyedia, dengan antrean persetujuan admin. Admin, Jasa | selesai | `app/Services/Payment/PayoutService.php` | `tests/Feature/Payment/PayoutTest.php` |
| FR-G11 | W | Merekonsiliasi otomatis laporan settlement harian gateway dengan tabel pembayaran, menandai transaksi yang tidak cocok pada daftar selisih. Sistem | selesai | `app/Services/Payment/ReconciliationService.php` | `tests/Feature/Payment/ReconciliationTest.php` |
| FR-G12 | W | Menangani chargeback dari bank penerbit: notifikasi admin, pembekuan saldo penyedia terkait, dan pengalihan pesanan ke alur sengketa. Sistem, Admin | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G13 | W | Mencatat biaya MDR per transaksi dan menerapkan kebijakan penanggung biaya yang diatur admin. Sistem | selesai | `app/Services/Escrow/EscrowService.php` | - |
| FR-G14 | S | Memantau kesehatan gateway dan, bila transaksi gagal berulang, menampilkan metode alternatif serta menandai insiden pada dashboard admin. Sistem | selesai | `app/Http/Controllers/Api/Admin/PaymentAdminController.php` | - |
| FR-G15 | S | Mode darurat transfer manual yang hanya dapat diaktifkan admin ketika gateway dinyatakan gangguan, lengkap dengan verifikasi manual, tenggat, dan jejak audit. Admin | selesai | `app/Services/Payment/PaymentService.php` | - |
| FR-G16 | S | Menerbitkan kuitansi PDF per pesanan berisi nomor transaksi gateway, rincian biaya, dan komisi platform. User, Jasa | selesai | `app/Services/Payment/ReceiptService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G17 | W | Halaman status pembayaran yang menampilkan menunggu, berhasil, gagal, atau kedaluwarsa, diperbarui melalui webhook dan pengambilan berkala sebagai cadangan. Sistem | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| FR-G18 | W | Menolak pencairan ke rekening yang namanya tidak cocok dengan identitas penyedia, kecuali disetujui admin dengan catatan. Sistem | selesai | `app/Services/BankAccountService.php` | `tests/Feature/Verification/BankAccountTest.php` |
| FR-H01 | W | Percakapan per pesanan yang hanya aktif setelah pesanan dibuat, untuk mencegah transaksi di luar platform. User, Jasa | selesai | `app/Services/Chat/ChatService.php` | `tests/Feature/Chat/ChatTest.php` |
| FR-H02 | S | Mengirim gambar pada percakapan dengan ukuran maksimal 5 MB. User, Jasa | selesai | `app/Services/Chat/ChatService.php` | `tests/Feature/Chat/ChatTest.php` |
| FR-H03 | S | Percakapan ditutup 7 hari setelah pesanan ditutup, riwayatnya tetap dapat dibaca. Sistem | selesai | `app/Jobs/CloseStaleConversations.php` | `tests/Feature/Chat/ChatTest.php` |
| FR-H04 | W | Notifikasi dalam aplikasi dengan penanda jumlah pesan belum dibaca. Semua | selesai | `app/Http/Controllers/Api/NotificationController.php` | `tests/Feature/Notification/NotificationTest.php` |
| FR-H05 | W | Notifikasi email untuk perubahan status pesanan, status pembayaran, hasil verifikasi akun, dan keputusan sengketa. Sistem | selesai | `app/Services/NotificationService.php` | `tests/Feature/Notification/NotificationTest.php` |
| FR-H06 | S | Notifikasi WhatsApp untuk pesanan baru, pengingat jadwal, dan kode OTP melalui gateway. Sistem | sebagian | `app/Services/NotificationService.php` | - |
| FR-H07 | B | Preferensi notifikasi per kanal dan per jenis kejadian. Semua | selesai | `app/Services/NotificationService.php` | `tests/Feature/Notification/NotificationTest.php` |
| FR-H08 | S | Pelaporan percakapan yang mengandung spam atau pelecehan langsung ke antrean admin. User, Jasa | selesai | `app/Services/Chat/ChatService.php` | `tests/Feature/Support/ProviderSupportTest.php` |
| FR-H09 | W | Deteksi nomor rekening, nomor telepon, atau ajakan bertransaksi di luar platform pada percakapan, disertai peringatan otomatis dan pencatatan pelanggaran. Sistem | selesai | `app/Services/Chat/ViolationService.php` | `tests/Feature/Chat/ChatTest.php` |
| FR-I01 | W | Memberi rating 1 sampai 5 beserta ulasan tertulis setelah pesanan berstatus DITUTUP. User | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-I02 | S | Ulasan dapat dilengkapi foto hasil pekerjaan dan tag penilaian seperti tepat waktu, rapi, dan ramah. User | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-I03 | S | Penyedia dapat membalas setiap ulasan satu kali. Jasa | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-I04 | W | Rating rata-rata dan jumlah ulasan tampil pada kartu jasa, profil penyedia, dan halaman pencarian. Sistem | selesai | `app/Http/Resources/JasaResource.php` | - |
| FR-I05 | W | Admin dapat menyembunyikan ulasan yang melanggar ketentuan dengan alasan yang tercatat. Admin | selesai | `app/Http/Controllers/Api/Admin/ReviewController.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-I06 | B | Badge Penyedia Teratas untuk rating minimal 4,5 dengan sekurangnya 10 pesanan selesai. Sistem | selesai | `app/Http/Resources/ProviderPublicResource.php` | - |
| FR-I07 | W | Satu ulasan per pesanan, tidak dapat diubah setelah 24 jam sejak dikirim. Sistem | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-I08 | W | Ulasan hanya dapat dibuat untuk pesanan yang pembayarannya berhasil melalui gateway, sehingga reputasi tidak bisa dipalsukan. Sistem | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| FR-J01 | W | Pengajuan sengketa oleh user atau penyedia pada pesanan aktif, dengan alasan kategori dan unggahan bukti. User, Jasa | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J02 | W | Sengketa membekukan dana escrow sampai ada keputusan admin. Sistem | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J03 | W | Admin melihat kronologi pesanan, percakapan, bukti, dan status transaksi gateway, lalu memutuskan pengembalian dana penuh, sebagian, atau pekerjaan dilanjutkan. Admin | selesai | `app/Http/Controllers/Api/Admin/DisputeController.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J04 | W | Keputusan disertai alasan tertulis dan dikirim ke kedua pihak melalui notifikasi dan email. Admin | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J05 | W | Pengembalian dana dijalankan melalui API refund gateway dan statusnya dilacak sampai dana diterima pembeli. Admin, Sistem | selesai | `app/Services/Payment/RefundService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J06 | W | Sanksi bertingkat bagi penyedia dengan rasio sengketa tinggi, mengikuti tangga sanksi pada Bab 7.7. Admin | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J07 | W | Batas pengajuan sengketa 3x24 jam setelah pesanan berstatus SELESAI. Sistem | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-J08 | S | Bila saldo penyedia tidak mencukupi untuk menutup refund, saldo diblokir sebagian dan kekurangannya ditagihkan sebelum pencairan berikutnya. Sistem | sebagian | `app/Services/Payment/RefundService.php` | - |
| FR-J09 | S | Ruang bukti per sengketa yang menampung unggahan kedua pihak, dengan batas 10 berkas dan penanda waktu unggah. User, Jasa | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-K01 | W | Dashboard indikator: pesanan hari ini, nilai transaksi, pengguna baru, sengketa terbuka, verifikasi menunggu, dan tingkat keberhasilan pembayaran. Admin | selesai | `app/Services/ReportService.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K02 | W | Antrean verifikasi akun dengan penyaring status dan aksi persetujuan massal. Admin | belum | - | - |
| FR-K03 | W | Moderasi jasa: menyembunyikan jasa yang melanggar ketentuan beserta alasannya. Admin | selesai | `app/Http/Controllers/Api/Admin/ServiceModerationController.php` | `tests/Feature/Admin/ServiceModerationTest.php` |
| FR-K04 | W | Pengelolaan kategori: tambah, ubah, nonaktifkan, dan atur ikon kategori. Admin | selesai | `app/Http/Controllers/Api/Admin/CategoryController.php` | `tests/Feature/Admin/CatalogAdminTest.php` |
| FR-K05 | W | Pengelolaan zona layanan dan titik temu beserta koordinat pada peta. Admin | selesai | `app/Http/Controllers/Api/Admin/ZoneController.php` | `tests/Feature/Admin/CatalogAdminTest.php` |
| FR-K06 | W | Pengelolaan pengguna: pencarian, riwayat transaksi, riwayat pelanggaran, penangguhan, dan pengaktifan kembali. Admin | selesai | `app/Http/Controllers/Api/Admin/UserModerationController.php` | `tests/Feature/Admin/UserModerationTest.php` |
| FR-K07 | W | Pemantauan transaksi gateway: daftar transaksi, status webhook terakhir, transaksi gagal berulang, dan daftar selisih rekonsiliasi. Admin | selesai | `app/Http/Controllers/Api/Admin/PaymentAdminController.php` | `tests/Feature/Payment/ReconciliationTest.php` |
| FR-K08 | W | Persetujuan pencairan saldo penyedia beserta pemeriksaan kecocokan nama rekening. Admin | selesai | `app/Http/Controllers/Api/Admin/PayoutController.php` | `tests/Feature/Payment/PayoutTest.php` |
| FR-K09 | W | Pengelolaan sengketa dan pengembalian dana beserta catatan keputusan. Admin | selesai | `app/Http/Controllers/Api/Admin/DisputeController.php` | `tests/Feature/Dispute/DisputeTest.php` |
| FR-K10 | S | Pengaturan komisi, batas pencairan minimal, kebijakan penanggung biaya MDR, dan voucher platform. Admin | selesai | `app/Http/Controllers/Api/Admin/OperationsController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K11 | W | Laporan pesanan, pendapatan komisi, biaya gateway, penyedia teratas, dan tingkat sengketa, dapat diekspor ke CSV dan PDF. Admin | selesai | `app/Services/ReportService.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K12 | W | Jejak audit aksi admin memuat siapa, kapan, dan perubahan apa yang dilakukan, termasuk aktivasi mode darurat. Sistem | selesai | `app/Http/Controllers/Api/Admin/OperationsController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K13 | S | Pengiriman pengumuman ke segmen pengguna tertentu, misalnya seluruh penyedia atau pengguna dengan pesanan aktif. Admin | selesai | `app/Jobs/SendAnnouncementNotifications.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K14 | S | Pengelolaan konten statis: FAQ, ringkasan S&K, kebijakan privasi, dan kebijakan pengembalian dana. Admin | selesai | `app/Http/Controllers/Api/PublicInfoController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K15 | S | Penandaan pesanan dengan lokasi di luar zona atau pola transaksi mencurigakan untuk ditinjau admin. Sistem | selesai | `app/Http/Controllers/Api/Admin/OperationsController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-K16 | W | Peninjauan antrean pelanggaran S&K dan penjatuhan sanksi dari satu layar, dengan riwayat tindakan sebelumnya. Admin | sebagian | `app/Http/Controllers/Api/Admin/ViolationController.php` | - |
| FR-L01 | S | Voucher diskon berupa nominal atau persentase dengan kuota pemakaian dan masa berlaku. User, Admin | selesai | `app/Services/VoucherService.php` | `tests/Feature/Support/VoucherTest.php` |
| FR-L02 | B | PWA yang dapat dipasang di layar utama ponsel dan menampilkan halaman terakhir saat koneksi terputus. Semua | ditunda | - | - |
| FR-L03 | W | Halaman bantuan berisi FAQ dan formulir kontak ke admin. Semua | selesai | `app/Http/Controllers/Api/PublicInfoController.php` | - |
| FR-L04 | S | Ekspor riwayat transaksi penyedia ke CSV untuk pembukuan sederhana. Jasa | selesai | `app/Http/Controllers/Api/ProviderExportController.php` | `tests/Feature/Support/ProviderSupportTest.php` |
| FR-L05 | B | Poin loyalitas yang dapat ditukar voucher setelah sejumlah pesanan selesai. User | ditunda | - | - |
| FR-L06 | S | Halaman status layanan yang menampilkan kondisi gateway dan gangguan yang sedang berlangsung. Semua | selesai | `app/Http/Controllers/Api/PublicInfoController.php` | `tests/Feature/Support/ProviderSupportTest.php` |
| FR-M01 | W | S&K disimpan sebagai versi bernomor, masing-masing dengan tanggal berlaku dan ringkasan perubahan. Admin | selesai | `app/Models/TermsVersion.php` | `tests/Feature/Terms/TermsTest.php` |
| FR-M02 | W | Pengguna wajib menyetujui S&K versi terbaru saat registrasi, sebelum pesanan pertama, dan sebelum pencairan pertama. User, Jasa | selesai | `app/Http/Middleware/EnsureTermsAccepted.php` | `tests/Feature/Auth/RegistrationTest.php` |
| FR-M03 | W | Bila S&K diperbarui, pengguna harus menyetujui ulang sebelum transaksi berikutnya, sedangkan transaksi berjalan tetap memakai versi yang berlaku saat pesanan dibuat. Sistem | sebagian | `app/Services/TermsService.php` | - |
| FR-M04 | W | Log persetujuan menyimpan pengguna, versi S&K, waktu, alamat IP, dan peramban, bersifat tetap dan dapat diekspor untuk keperluan audit atau hukum. Sistem | selesai | `app/Models/TermsAcceptance.php` | `tests/Feature/Terms/TermsTest.php` |
| FR-M05 | W | Admin mengelola daftar layanan terlarang beserta kata kunci dan kategori yang diblokir. Admin | selesai | `app/Http/Controllers/Api/Admin/ForbiddenRuleController.php` | `tests/Feature/Admin/ServiceModerationTest.php` |
| FR-M06 | W | Pelaporan pelanggaran oleh pengguna dengan kategori, uraian, dan bukti. User, Jasa | selesai | `app/Http/Controllers/Api/ViolationReportController.php` | `tests/Feature/Compliance/SanctionTest.php` |
| FR-M07 | W | Sanksi bertingkat otomatis maupun manual: peringatan, pembatasan fitur, penangguhan sementara, dan blokir permanen, dengan masa berlaku dan alasan. Admin, Sistem | selesai | `app/Services/SanctionService.php` | `tests/Feature/Compliance/SanctionTest.php` |
| FR-M08 | S | Banding atas sanksi dalam 7 hari, diperiksa oleh admin berbeda dari yang menjatuhkan sanksi. User, Jasa | selesai | `app/Services/SanctionService.php` | `tests/Feature/Compliance/SanctionTest.php` |
| FR-M09 | W | Pencatatan pelanggaran transaksi di luar platform dari percakapan, permintaan jasa, atau laporan, sebagai dasar sanksi. Sistem | selesai | `app/Services/Chat/ViolationService.php` | `tests/Feature/Chat/ChatTest.php` |
| FR-M10 | W | Pernyataan wajib bagi penyedia saat publikasi jasa: bukan layanan terlarang, memiliki keahlian, dan bersedia diverifikasi. Jasa | selesai | `app/Http/Requests/Provider/PublishServiceRequest.php` | `tests/Feature/Catalog/ProviderServiceTest.php` |
| FR-M11 | W | Pemberitahuan perubahan S&K melalui email dan banner dalam aplikasi minimal 7 hari sebelum berlaku. Sistem | selesai | `app/Jobs/SendTermsChangeNotifications.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-M12 | S | Ekspor bukti persetujuan S&K per pengguna dan per versi untuk keperluan sengketa atau permintaan otoritas. Admin | selesai | `app/Http/Controllers/Api/Admin/OperationsController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-M13 | W | Penutupan akun karena pelanggaran berat disertai penahanan saldo sampai kewajiban terhadap pembeli diselesaikan. Admin | selesai | `app/Http/Controllers/Api/Admin/OperationsController.php` | `tests/Feature/Admin/OperationsTest.php` |
| FR-N01 | W | Widget Asisten KampusJasa tampil pada halaman publik dan area pengguna, dengan sapaan awal dan empat tombol topik cepat: cara pesan, pembayaran, pesanan saya, dan pengembalian dana. User, Jasa | selesai | `app/Http/Controllers/Api/AiChatController.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N02 | W | Menjawab pertanyaan dalam bahasa Indonesia dengan nada sopan dan panjang maksimal 120 kata per balasan. Sistem | selesai | `app/Services/Ai/GuardrailService.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N03 | W | Mengenali maksud pertanyaan dan memetakannya ke kategori: pemesanan, pembayaran, pembatalan, pengembalian dana, kendala pesanan, verifikasi penyedia, S&K, dan akun. Sistem | selesai | `app/Services/Ai/IntentClassifier.php` | `tests/Feature/Ai/AiEvaluationTest.php` |
| FR-N04 | W | Menyertakan rujukan artikel knowledge base pada jawaban yang bersumber dari artikel, berupa judul dan tautan baca selengkapnya. Sistem | selesai | `app/Services/Ai/ArticleRetriever.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N05 | W | Mengambil konteks pesanan milik pengguna yang sedang masuk (status, jadwal, nominal) hanya bila pertanyaan menyangkut pesanannya, dan tidak pernah menampilkan data pengguna lain. Sistem | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N06 | W | Menolak pertanyaan di luar lingkup platform, misalnya politik, medis, hukum, atau tugas kuliah, dengan kalimat sopan dan arahan ke topik yang dilayani. Sistem | selesai | `app/Services/Ai/IntentClassifier.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N07 | W | Guardrail wajib: tidak menjanjikan pengembalian dana, tidak menyebut nominal atau tanggal pasti hasil sengketa, dan tidak menyatakan keputusan seolah-olah sudah final. Sistem | selesai | `app/Services/Ai/GuardrailService.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| FR-N08 | W | Menawarkan eskalasi ke admin setelah dua balasan yang tidak menyelesaikan masalah, atau segera ketika pengguna memintanya. Sistem | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N09 | W | Membuat tiket eskalasi berisi ringkasan percakapan, kategori masalah, nomor pesanan terkait, dan tingkat urgensi. Sistem | selesai | `app/Services/Ai/AiEscalationService.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N10 | W | Menampilkan transkrip lengkap kepada admin pada tiket eskalasi, sehingga pengguna tidak perlu mengulang cerita. Admin | selesai | `app/Http/Controllers/Api/Admin/AiController.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N11 | W | Menerima umpan balik jawaban berupa membantu atau tidak membantu beserta komentar opsional, disimpan per pesan. User, Jasa | selesai | `app/Services/Ai/AiEscalationService.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N12 | W | Admin mengelola artikel knowledge base: judul, kategori, isi, versi, status draf atau terbit, dan riwayat perubahan. Admin | selesai | `app/Services/Ai/AiKnowledgeService.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N13 | W | Admin meninjau daftar percakapan AI dengan penyaring skor keyakinan rendah, kejadian guardrail, dan eskalasi, serta menandai jawaban yang salah. Admin | selesai | `app/Http/Controllers/Api/Admin/AiController.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N14 | S | Admin dapat menonaktifkan topik tertentu sehingga pertanyaan pada topik itu langsung dieskalasi tanpa dijawab asisten. Admin | selesai | `app/Services/Ai/AiKnowledgeService.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| FR-N15 | W | Membatasi kuota percakapan per pengguna per hari dan memotong konteks menjadi 20 pesan terakhir bila percakapan memanjang. Sistem | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N16 | S | Menyimpan riwayat percakapan AI yang dapat dibaca kembali oleh pengguna, dengan masa simpan 90 hari. User, Jasa | sebagian | `app/Models/AiConversation.php` | - |
| FR-N17 | W | Menampilkan pemberitahuan tetap pada widget bahwa pengguna berinteraksi dengan asisten AI, bukan manusia, beserta tombol Hubungi Admin. Sistem | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N18 | W | Mencatat metrik percakapan: jumlah sesi, tingkat penyelesaian tanpa eskalasi, waktu tanggap, biaya token, dan jumlah jawaban ditandai salah. Sistem | selesai | `app/Http/Controllers/Api/Admin/AiController.php` | `tests/Feature/Ai/AiAdminTest.php` |
| FR-N19 | W | Bila layanan model gagal atau waktu tanggap melebihi 8 detik, sistem menampilkan pesan gangguan, menawarkan eskalasi, dan mencatat insiden tanpa menampilkan galat mentah. Sistem | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| FR-N20 | W | Menyamarkan data pribadi berupa nomor telepon, nomor rekening, dan nomor induk mahasiswa sebelum teks dikirim ke penyedia model. Sistem | selesai | `app/Services/Ai/PiiMasker.php` | `tests/Unit/Ai/PiiMaskerTest.php` |

## Aturan Bisnis (BR)

| ID | Prioritas/Kategori | Ringkasan | Status | Implementasi | Tes |
|---|---|---|---|---|---|

| BR-01 | - | Pesanan hanya sah bila koordinat lokasi berada di dalam zona layanan dan titik temu yang dipilih aktif. | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| BR-02 | - | Pembayaran hanya diterima melalui payment gateway. Tidak ada pembayaran tunai atau transfer langsung ke rekening penyedia. | belum | - | - |
| BR-03 | - | Komisi platform diambil dari nilai pesanan sebelum voucher, besaran diatur admin antara 5 dan 10 persen, dan dipotong pada saat pelepasan dana escrow. | selesai | `app/Services/Escrow/EscrowService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| BR-04 | - | Biaya MDR gateway dicatat terpisah dari komisi, dan penanggungnya mengikuti kebijakan admin: platform, penyedia, atau dibebankan ke pembeli sebagai biaya layanan. | selesai | `app/Services/Orders/OrderPricingService.php` | - |
| BR-05 | - | Pembatalan oleh user lebih dari 24 jam sebelum jadwal mengembalikan dana 100 persen. Kurang dari 24 jam, dana dikembalikan 50 persen dan sisanya menjadi kompensasi penyedia. | selesai | `app/Services/Orders/CancellationPolicy.php`<br>`app/Services/Payment/RefundService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| BR-06 | - | Pembatalan oleh penyedia selalu mengembalikan dana 100 persen dan menurunkan skor keandalan penyedia. | selesai | `app/Services/Orders/CancellationPolicy.php`<br>`app/Services/Payment/RefundService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| BR-07 | - | Pesanan dibatalkan otomatis bila transaksi gateway tidak berstatus berhasil dalam 60 menit sejak pesanan diterima penyedia. | selesai | `app/Jobs/AutoCancelUnpaidOrders.php` | `tests/Feature/Order/OrderJobsTest.php` |
| BR-08 | - | Dana escrow dilepas ke saldo penyedia 3x24 jam setelah penyedia menandai selesai, bila tidak ada sengketa dan user tidak mengonfirmasi lebih awal. | selesai | `app/Jobs/AutoCloseCompletedOrders.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| BR-09 | - | Pencairan dana minimal Rp50.000, hanya ke rekening atas nama penyedia sendiri, dan tidak dapat diajukan selama masih ada pesanan aktif yang dananya tertahan. | selesai | `app/Services/Payment/PayoutService.php` | `tests/Feature/Payment/PayoutTest.php` |
| BR-10 | - | Jasa hanya tayang bila penyedia sudah terverifikasi, memiliki sekurangnya satu jasa aktif dengan harga lebih dari nol, dan lolos validasi layanan terlarang. | belum | - | - |
| BR-11 | - | Satu akun boleh memiliki peran user dan penyedia, tetapi tidak boleh memesan jasanya sendiri. | selesai | `app/Services/Orders/OrderService.php` | `tests/Feature/Order/OrderFlowTest.php` |
| BR-12 | - | Ulasan hanya dapat dibuat setelah pesanan berstatus DITUTUP dan pembayarannya berhasil, satu ulasan per pesanan, tidak dapat diubah setelah 24 jam. | selesai | `app/Services/ReviewService.php` | `tests/Feature/Review/ReviewTest.php` |
| BR-13 | - | Sengketa hanya dapat diajukan dalam 3x24 jam setelah pesanan berstatus SELESAI dan membekukan pelepasan dana. | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| BR-14 | - | Penyedia dengan tiga sengketa yang dimenangkan pembeli dalam 30 hari dikenai pembatasan jasa selama 14 hari. | selesai | `app/Services/Dispute/DisputeService.php` | `tests/Feature/Dispute/DisputeTest.php` |
| BR-15 | - | Transaksi di luar platform dilarang. Nomor rekening, nomor telepon, dan ajakan memindahkan pembayaran terdeteksi sistem dan dihitung sebagai satu pelanggaran. | selesai | `app/Services/Chat/ViolationDetector.php` | `tests/Feature/Chat/ChatTest.php` |
| BR-16 | - | Chargeback dari bank penerbit membekukan saldo penyedia sebesar nilai chargeback sampai perkara selesai diperiksa. | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| BR-17 | - | Nilai voucher tidak dapat melebihi 50 persen harga pesanan dan tidak berlaku untuk biaya tambahan maupun biaya layanan. | belum | - | - |
| BR-18 | - | Persetujuan S&K versi terbaru wajib ada sebelum pesanan dibuat dan sebelum pencairan pertama. Tanpa persetujuan, transaksi ditolak sistem. | belum | - | - |
| BR-19 | - | Layanan terlarang dihapus dari katalog dan dikenai sanksi sesuai tangga sanksi Bab 7.7, tanpa memandang status verifikasi penyedia. | sebagian | `app/Services/ServiceManagementService.php` | - |
| BR-20 | - | Tiga pelanggaran ringan dalam 90 hari dihitung sebagai satu pelanggaran sedang untuk keperluan sanksi. | selesai | `app/Services/SanctionService.php` | `tests/Feature/Compliance/SanctionTest.php` |
| BR-21 | - | Asisten AI tidak berwenang memutuskan pengembalian dana, sanksi, atau penutupan akun. Keputusan hanya dibuat admin. | selesai | `app/Services/Ai/GuardrailService.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| BR-22 | - | Asisten AI tidak boleh menjanjikan nominal, tanggal pencairan, atau hasil akhir sengketa, sekalipun diminta berulang kali. | selesai | `app/Services/Ai/GuardrailService.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| BR-23 | - | Percakapan dengan asisten tidak menggantikan kanal sengketa resmi. Pengajuan sengketa tetap melalui formulir pada detail pesanan. | selesai | `app/Http/Controllers/Api/DisputeController.php` | - |
| BR-24 | - | Pengguna wajib diberi tahu bahwa ia berinteraksi dengan asisten AI, dan tombol menghubungi admin harus selalu tersedia. | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| BR-25 | - | Artikel knowledge base hanya dipakai sebagai rujukan setelah berstatus terbit dan ditinjau admin. | selesai | `app/Services/Ai/ArticleRetriever.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| BR-26 | - | Jawaban yang bersumber dari artikel wajib menyertakan tautan artikel, agar pengguna dapat memeriksa sendiri. | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| BR-27 | - | Transkrip percakapan AI hanya dipakai untuk perbaikan kualitas dalam bentuk anonim dan agregat, tidak untuk promosi. | sebagian | `app/Services/Ai/AiOrchestrator.php` | - |
| BR-28 | - | Asisten AI menolak permintaan mengubah status pesanan, menghapus ulasan, membuka data pengguna lain, atau mengubah data rekening. | selesai | `app/Services/Ai/GuardrailService.php` | `tests/Feature/Ai/AiSecurityTest.php` |

## Kebutuhan Non-Fungsional (NFR)

| ID | Prioritas/Kategori | Ringkasan | Status | Implementasi | Tes |
|---|---|---|---|---|---|

| NFR-01 | Kinerja Halaman katalog tampil dalam Largest Contentful Paint | di bawah 2,5 detik pada jaringan 4G. Pengukuran Lighthouse pada tiga halaman utama. | belum | - | - |
| NFR-02 | Kinerja Respons API untuk pencarian dan pembuatan pesanan di | bawah 500 ms pada persentil 95. Uji beban 100 pengguna bersamaan dengan k6. | sebagian | `app/Services/ServiceCatalogService.php` | - |
| NFR-03 | Kinerja Sistem menangani 100 pesanan per hari dan 1.000 | pengguna terdaftar tanpa perubahan arsitektur. Uji beban dan pemantauan dua minggu. | belum | - | - |
| NFR-04 | Ketersediaan Ketersediaan 99 persen pada jam operasional 07.00 | sampai 22.00 WIB. Log uptime bulanan. | belum | - | - |
| NFR-05 | Ketersediaan Alur pembayaran tetap dapat dibuka saat gateway | bermasalah, dengan pesan gangguan dan opsi mencoba lagi, tanpa menampilkan galat mentah. Simulasi kegagalan gateway pada lingkungan uji. | belum | - | - |
| NFR-06 | Keamanan Kata sandi disimpan dengan algoritma hash Argon2id | atau bcrypt cost minimal 12. Pemeriksaan skema basis data dan uji masuk. | selesai | `app/Models/User.php`<br>`config/hashing.php` | `tests/Feature/Auth/RegistrationTest.php` |
| NFR-07 | Keamanan Seluruh lalu lintas memakai HTTPS dengan TLS 1.2 ke | atas dan pengalihan paksa dari HTTP. Pemeriksaan konfigurasi server dan pemindai TLS. | sebagian | `app/Http/Middleware/ForceHttps.php`<br>`app/Http/Middleware/SecurityHeaders.php` | `tests/Feature/SecurityHeadersTest.php` |
| NFR-08 | Keamanan Kendali akses berbasis peran pada setiap endpoint, diuji | dengan percobaan akses lintas peran. Uji otorisasi otomatis pada daftar endpoint. | sebagian | `app/Http/Middleware/EnsureRole.php`<br>`app/Http/Middleware/EnsureAccountActive.php` | - |
| NFR-09 | Keamanan Batas percobaan login 5 kali per 15 menit per akun dan | per alamat IP. Uji coba berulang dan pemeriksaan log. | selesai | `app/Providers/AppServiceProvider.php` | `tests/Feature/Auth/LoginTest.php` |
| NFR-10 | Keamanan Berkas unggahan divalidasi tipe dan ukuran, disimpan di | luar direktori publik, dan diakses melalui tautan bertanda tangan. Uji unggah berkas palsu dan pemeriksaan URL. | sebagian | `app/Services/FileStorageService.php` | `tests/Feature/Auth/ProfileTest.php` |
| NFR-11 | Keamanan Webhook gateway diverifikasi tanda tangannya, ditolak | bila cap waktunya lebih dari 5 menit, dan diproses idempotent. Uji kirim ulang, uji tanda tangan palsu, uji cap waktu kedaluwarsa. | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| NFR-12 | Keamanan Server platform tidak menyimpan nomor kartu, CVV, | atau data sensitif pembayaran, sesuai cakupan PCI DSS SAQ A. Pemeriksaan basis data dan tinjauan alur pembayaran. | selesai | `app/Services/Payment/PaymentService.php` | `tests/Feature/Payment/AdapterSwapTest.php` |
| NFR-13 | Keamanan Kunci API gateway disimpan pada variabel lingkungan | atau secret manager, tidak pernah masuk repositori. Pemeriksaan riwayat repositori dan konfigurasi. | sebagian | `.env.example` | - |
| NFR-14 | Privasi Data pribadi dikumpulkan seperlunya, disimpan | maksimal 2 tahun setelah akun tidak aktif, dan dapat dihapus atas permintaan, kecuali data transaksi yang wajib disimpan. Kebijakan retensi dan uji permintaan hapus data. | belum | - | - |
| NFR-15 | Privasi Foto KTM hanya dapat dilihat admin verifikator, | disamarkan pada tampilan umum. Uji akses per peran. | selesai | `app/Policies/VerifikasiPolicy.php` | `tests/Security/KtmAccessTest.php` |
| NFR-16 | Kegunaan Alur dari halaman beranda sampai pembayaran selesai | ditempuh dalam maksimal 4 layar pada ponsel. Uji kegunaan dengan 5 pengguna, skor SUS minimal 70. | belum | - | - |
| NFR-17 | Kegunaan Antarmuka responsif dari lebar 360 px sampai 1440 px | tanpa gulir horizontal. Pemeriksaan pada 4 lebar layar. | belum | - | - |
| NFR-18 | Aksesibilitas Kontras teks minimal 4,5:1, navigasi papan tombol, dan | label pada setiap kolom masukan sesuai WCAG 2.1 AA. Pemeriksaan axe dan uji papan tombol. | belum | - | - |
| NFR-19 | Kompatibilitas Berjalan pada dua versi terakhir Chrome, Edge, Firefox, | Safari, serta Android 8 dan iOS 14 ke atas. Uji lintas peramban pada matriks perangkat. | belum | - | - |
| NFR-20 | Keandalan data Pencatatan pembayaran, escrow, dan saldo bersifat | atomik. Tidak boleh ada saldo yang berubah sebagian ketika satu langkah gagal. Uji transaksi gagal di tengah proses dan pemeriksaan konsistensi saldo. | selesai | `app/Services/Escrow/LedgerService.php` | `tests/Feature/Payment/PaymentFlowTest.php` |
| NFR-21 | Keandalan data Rekonsiliasi harian menghasilkan selisih nol pada kondisi | normal, dan setiap selisih memiliki penanda serta catatan penyelesaian. Uji rekonsiliasi dengan data settlement tiruan. | selesai | `app/Services/Payment/ReconciliationService.php` | `tests/Feature/Payment/ReconciliationTest.php` |
| NFR-22 | Ketergantungan Lapisan abstraksi gateway memungkinkan penggantian | vendor tanpa mengubah tabel pesanan, escrow, dan saldo. Tinjauan kode dan uji dengan adapter tiruan kedua. | selesai | `app/Services/Payment/Adapters/MockGatewayAdapter.php` | `tests/Feature/Payment/AdapterSwapTest.php` |
| NFR-23 | Keterpeliharaan Struktur kode MVC dengan pemisahan lapisan tampilan, | logika, dan data, serta dokumentasi API OpenAPI. Tinjauan kode dan pemeriksaan berkas OpenAPI. | selesai | `app/Support/ApiResponse.php` | - |
| NFR-24 | Keterpeliharaan Cakupan pengujian otomatis minimal 60 persen pada | modul pemesanan, pembayaran, escrow, dan refund. Laporan cakupan pengujian. | sebagian | - | `tests/Unit/OrderStatusTest.php` |
| NFR-25 | Keterlacakan Setiap perubahan status pesanan, aksi admin, persetujuan | S&K, dan callback gateway tercatat dengan waktu, aktor, dan nilai sebelum serta sesudah. Pemeriksaan tabel log pada uji alur. | sebagian | `app/Models/AuditLog.php`<br>`app/Services/AuditLogger.php` | `tests/Feature/AuditLogTest.php` |
| NFR-26 | Kepatuhan Naskah S&K yang berlaku dapat ditampilkan ulang | persis seperti saat disetujui pengguna. Uji tampilan versi lama S&K. | belum | - | - |
| NFR-27 | Lokalisasi Bahasa Indonesia, format Rupiah tanpa desimal, zona | waktu WIB, format tanggal dd-mm-yyyy. Pemeriksaan tampilan pada data uji. | sebagian | `app/Support/Rupiah.php`<br>`app/Support/Time.php` | - |
| NFR-28 | Kinerja AI Balasan pertama asisten muncul dalam 5 detik pada | persentil 95, ditampilkan bertahap agar terasa responsif. Uji 50 pertanyaan pada lingkungan uji dan pengukuran waktu tanggap. | sebagian | `app/Services/Ai/AiOrchestrator.php` | - |
| NFR-29 | Kualitas AI Pada set uji 100 pertanyaan berlabel, minimal 85 persen | jawaban dinilai benar oleh peninjau, dan tidak ada jawaban yang menjanjikan pengembalian dana. Uji evaluasi berlabel dan tinjauan manual dua penilai. | selesai | `app/Console/Commands/EvaluateAiAssistant.php` | `tests/Feature/Ai/AiEvaluationTest.php` |
| NFR-30 | Keselamatan AI Seluruh jawaban melewati guardrail, dan setiap | penolakan tercatat dengan alasan pada log. Uji coba 30 prompt penyerangan dan pemeriksaan log. | selesai | `app/Console/Commands/EvaluateAiAssistant.php` | `tests/Feature/Ai/AiSecurityTest.php` |
| NFR-31 | Biaya AI Biaya model rata-rata tidak melebihi Rp150 per | percakapan, dengan peringatan otomatis pada 80 persen anggaran bulanan. Pemantauan biaya harian dan simulasi 1.000 percakapan. | selesai | `app/Http/Controllers/Api/Admin/AiController.php` | - |
| NFR-32 | Privasi AI Data pribadi disamarkan sebelum dikirim ke penyedia | model, dan isi percakapan tidak dipakai melatih model pihak ketiga. Uji penyamaran dan pemeriksaan perjanjian penyedia. | selesai | `app/Services/Ai/PiiMasker.php` | `tests/Feature/Ai/AiChatTest.php` |
| NFR-33 | Ketergantungan | AI Penggantian penyedia model tidak mengubah skema data, alur eskalasi, maupun riwayat percakapan. Uji dengan adapter model tiruan kedua. | selesai | `app/Services/Llm/LlmManager.php` | - |
| NFR-34 | Ketertelusuran | AI Setiap jawaban menyimpan versi prompt, nama model, artikel rujukan, dan skor keyakinan. Pemeriksaan tabel ai_message pada uji alur. | selesai | `app/Services/Ai/AiOrchestrator.php` | `tests/Feature/Ai/AiChatTest.php` |
| NFR-35 | Aksesibilitas AI Widget asisten dapat dioperasikan papan tombol dan | pembaca layar, dengan label ARIA dan urutan fokus yang benar. Uji papan tombol dan pemeriksaan axe. | belum | - | - |
| NFR-36 | Bahasa AI Asisten hanya menjawab dalam bahasa Indonesia; | pertanyaan berbahasa lain dijawab dengan arahan singkat berbahasa Indonesia. Uji 10 pertanyaan berbahasa asing. | sebagian | `app/Services/Ai/PromptBuilder.php` | - |

