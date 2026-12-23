<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin\AiController as AdminAiController;
use App\Http\Controllers\Api\Admin\AppealController as AdminAppealController;
use App\Http\Controllers\Api\Admin\BankAccountController as AdminBankAccountController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Api\Admin\ForbiddenRuleController;
use App\Http\Controllers\Api\Admin\OperationsController as AdminOperationsController;
use App\Http\Controllers\Api\Admin\PaymentAdminController;
use App\Http\Controllers\Api\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Api\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\Admin\SanctionController as AdminSanctionController;
use App\Http\Controllers\Api\Admin\ServiceModerationController;
use App\Http\Controllers\Api\Admin\UserModerationController;
use App\Http\Controllers\Api\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Api\Admin\ViolationController as AdminViolationController;
use App\Http\Controllers\Api\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\Api\Admin\ZoneController as AdminZoneController;
use App\Http\Controllers\Api\AiChatController;
use App\Http\Controllers\Api\AppealController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankAccountController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\Api\FavoritesController;
use App\Http\Controllers\Api\GeocodingController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PayoutController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProviderExportController;
use App\Http\Controllers\Api\ProviderOfferController;
use App\Http\Controllers\Api\ProviderServiceController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\PublicInfoController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Controllers\Api\TermsController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\ViolationReportController;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API KampusJasa
|--------------------------------------------------------------------------
| Prefix /api. Autentikasi token Sanctum. Setiap route terlindungi wajib
| memiliki middleware peran + policy (NFR-08).
*/

Route::get('/health', HealthController::class)->name('api.health');

Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:api')->name('google.redirect');
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:api')->name('google.callback');
    Route::post('/google/register', [GoogleAuthController::class, 'register'])->middleware('throttle:api')->name('google.register');
    Route::post('/google/exchange', [GoogleAuthController::class, 'exchange'])->middleware('throttle:api')->name('google.exchange');
});

// --- Publik: autentikasi ---
Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp')->name('verify-otp');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:otp')->name('resend-otp');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:api')->name('refresh');

    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-reset')->name('forgot-password');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('reset-password');
    Route::post('/reset-password/otp', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:otp')->name('reset-password.otp.send');
    Route::post('/reset-password/otp/verify', [PasswordResetController::class, 'resetWithOtp'])->middleware('throttle:password-reset')->name('reset-password.otp.verify');
});

// --- Publik: S&K ---
Route::get('/terms/current', [TermsController::class, 'current'])->name('api.terms.current');
Route::get('/terms/{nomorVersi}', [TermsController::class, 'show'])->name('api.terms.show');

// --- Publik: katalog referensi ---
Route::get('/categories', [CatalogController::class, 'categories'])->name('api.categories');
Route::get('/zones', [CatalogController::class, 'zones'])->name('api.zones');
Route::get('/meeting-points', [CatalogController::class, 'meetingPoints'])->name('api.meeting-points');
Route::get('/geocoding/search', [GeocodingController::class, 'search'])
    ->middleware('throttle:geocoding')
    ->name('api.geocoding.search');
Route::get('/geocoding/reverse', [GeocodingController::class, 'reverse'])
    ->middleware('throttle:geocoding')
    ->name('api.geocoding.reverse');

// --- Publik: katalog jasa ---
Route::get('/services', [PublicCatalogController::class, 'index'])->name('api.services.index');
Route::get('/services/suggestions', [PublicCatalogController::class, 'suggestions'])->name('api.services.suggestions');
Route::get('/services/{jasa}', [PublicCatalogController::class, 'show'])->name('api.services.show');
Route::get('/services/{jasa}/availability', [PublicCatalogController::class, 'availability'])->name('api.services.availability');
Route::get('/services/{jasa}/reviews', [ReviewController::class, 'forJasa'])->name('api.services.reviews');
Route::get('/providers/{user}', [PublicCatalogController::class, 'provider'])->name('api.providers.show');

// --- Publik: konten, pengumuman, status layanan, bantuan ---
Route::get('/content/{kunci}', [PublicInfoController::class, 'content'])->name('api.content.show');
Route::get('/announcements', [PublicInfoController::class, 'announcements'])->name('api.announcements');
Route::get('/status', [PublicInfoController::class, 'status'])->name('api.status');
Route::post('/help/contact', [PublicInfoController::class, 'helpContact'])
    ->middleware('throttle:password-reset')
    ->name('api.help.contact');

// --- Webhook gateway (tanpa auth, throttle ketat, tervalidasi tanda tangan) ---
Route::post('/webhooks/payments/{vendor}', [PaymentController::class, 'webhook'])
    ->middleware('throttle:webhook')
    ->name('api.webhooks.payments');

// --- Simulasi pembayaran sandbox (non-produksi) ---
if (! app()->environment('production')) {
    Route::post('/sandbox/payments/{reference}/pay', [PaymentController::class, 'sandboxPay'])
        ->middleware('throttle:webhook')
        ->name('api.sandbox.pay');
}

// --- Terautentikasi ---
Route::middleware(['auth:sanctum', 'auth.idle', 'active.account'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->name('api.auth.logout-all');
    Route::post('/auth/role', [AuthController::class, 'switchRole'])->name('api.auth.role');

    Route::prefix('profile')->name('api.profile.')->group(function (): void {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::post('/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:upload')->name('avatar');
        Route::post('/confirmation-otp', [ProfileController::class, 'requestConfirmationOtp'])->middleware('throttle:otp')->name('confirmation-otp');
        Route::post('/email', [ProfileController::class, 'requestEmailChange'])->middleware('throttle:otp')->name('email.request');
        Route::post('/email/verify', [ProfileController::class, 'verifyEmailChange'])->middleware('throttle:otp')->name('email.verify');
        Route::post('/password', [ProfileController::class, 'changePassword'])->middleware('throttle:password-reset')->name('password');
    });

    Route::post('/account/otp', [AccountController::class, 'sendOtp'])
        ->middleware('throttle:otp')
        ->name('api.account.otp');
    Route::delete('/account', [AccountController::class, 'destroy'])
        ->middleware('throttle:password-reset')
        ->name('api.account.destroy');

    Route::get('/devices', [DeviceController::class, 'index'])->name('api.devices.index');
    Route::delete('/devices/{tokenId}', [DeviceController::class, 'destroy'])->whereNumber('tokenId')->name('api.devices.destroy');

    Route::post('/terms/accept', [TermsController::class, 'accept'])->name('api.terms.accept');
    Route::get('/terms/acceptances/mine', [TermsController::class, 'myAcceptances'])->name('api.terms.acceptances.mine');

    Route::get('/favorites', [FavoritesController::class, 'index'])->name('api.favorites.index');
    Route::post('/favorites/{jasa}', [FavoritesController::class, 'store'])->name('api.favorites.store');
    Route::delete('/favorites/{jasa}', [FavoritesController::class, 'destroy'])->name('api.favorites.destroy');

    // --- Permintaan & penawaran ---
    Route::get('/requests', [ServiceRequestController::class, 'index'])->name('api.requests.index');
    Route::post('/requests', [ServiceRequestController::class, 'store'])
        ->middleware(['throttle:upload', 'terms.accepted', 'no.restriction'])
        ->name('api.requests.store');
    Route::get('/requests/{permintaan}', [ServiceRequestController::class, 'show'])->name('api.requests.show');
    Route::post('/requests/{permintaan}/close', [ServiceRequestController::class, 'close'])->name('api.requests.close');
    Route::get('/requests/{permintaan}/offers', [ServiceRequestController::class, 'offers'])->name('api.requests.offers');
    Route::post('/requests/{permintaan}/offers/{penawaran}/accept', [ServiceRequestController::class, 'accept'])
        ->middleware('terms.accepted')
        ->name('api.requests.offers.accept');

    // --- Pesanan ---
    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware(['throttle:upload', 'terms.accepted', 'no.restriction'])
        ->name('api.orders.store');
    Route::get('/orders/{pesanan}', [OrderController::class, 'show'])->name('api.orders.show');
    Route::post('/orders/{pesanan}/confirm', [OrderController::class, 'confirm'])->name('api.orders.confirm');
    Route::post('/orders/{pesanan}/cancel', [OrderController::class, 'cancel'])->name('api.orders.cancel');
    Route::get('/orders/{pesanan}/receipt', [OrderController::class, 'receipt'])->name('api.orders.receipt');
    Route::post('/orders/{pesanan}/reschedule', [OrderController::class, 'reschedule'])->name('api.orders.reschedule');
    Route::post('/orders/{pesanan}/reschedule/{perubahan}/approve', [OrderController::class, 'approveReschedule'])->name('api.orders.reschedule.approve');
    Route::post('/orders/{pesanan}/reschedule/{perubahan}/reject', [OrderController::class, 'rejectReschedule'])->name('api.orders.reschedule.reject');
    Route::post('/orders/{pesanan}/conversation/report', [ChatController::class, 'report'])->name('api.chat.report');

    // --- Pembayaran ---
    Route::get('/payments/methods', [PaymentController::class, 'methods'])->name('api.payments.methods');
    Route::post('/orders/{pesanan}/payment', [PaymentController::class, 'create'])
        ->middleware('idempotent')
        ->name('api.payments.create');
    Route::get('/orders/{pesanan}/payment', [PaymentController::class, 'status'])->name('api.payments.status');

    // --- Percakapan, notifikasi, ulasan ---
    Route::get('/orders/{pesanan}/conversation', [ChatController::class, 'conversation'])->name('api.chat.conversation');
    Route::get('/orders/{pesanan}/messages', [ChatController::class, 'messages'])->name('api.chat.messages');
    Route::post('/orders/{pesanan}/messages', [ChatController::class, 'store'])
        ->middleware('throttle:upload')
        ->name('api.chat.messages.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('api.notifications.unread');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('api.notifications.read-all');
    Route::post('/notifications/{notifikasi}/read', [NotificationController::class, 'read'])->name('api.notifications.read');
    Route::get('/notification-preferences', [NotificationController::class, 'preferences'])->name('api.notifications.preferences');
    Route::put('/notification-preferences', [NotificationController::class, 'updatePreference'])->name('api.notifications.preferences.update');

    Route::post('/orders/{pesanan}/review', [ReviewController::class, 'store'])->name('api.reviews.store');
    Route::patch('/reviews/{ulasan}', [ReviewController::class, 'update'])->name('api.reviews.update');

    // --- Sengketa, pelanggaran, sanksi, banding ---
    Route::get('/disputes', [DisputeController::class, 'index'])->name('api.disputes.index');
    Route::post('/orders/{pesanan}/disputes', [DisputeController::class, 'store'])->name('api.disputes.store');
    Route::get('/disputes/{sengketa}', [DisputeController::class, 'show'])->name('api.disputes.show');
    Route::post('/disputes/{sengketa}/evidence', [DisputeController::class, 'addEvidence'])
        ->middleware('throttle:upload')
        ->name('api.disputes.evidence');

    Route::post('/reports', [ViolationReportController::class, 'store'])
        ->middleware('throttle:upload')
        ->name('api.reports.store');

    Route::get('/sanctions/mine', [AppealController::class, 'mySanctions'])->name('api.sanctions.mine');
    Route::post('/appeals', [AppealController::class, 'store'])->name('api.appeals.store');
    Route::get('/appeals/mine', [AppealController::class, 'mine'])->name('api.appeals.mine');

    // --- Asisten AI (Modul N) ---
    Route::post('/ai/chat', [AiChatController::class, 'chat'])
        ->middleware('throttle:ai-chat')
        ->name('api.ai.chat');
    Route::post('/ai/escalate', [AiChatController::class, 'escalate'])
        ->middleware('throttle:ai-chat')
        ->name('api.ai.escalate');
    Route::post('/ai/feedback', [AiChatController::class, 'feedback'])
        ->middleware('throttle:ai-chat')
        ->name('api.ai.feedback');
    Route::get('/ai/conversations', [AiChatController::class, 'conversations'])->name('api.ai.conversations');
    Route::get('/ai/conversations/{aiConversation}', [AiChatController::class, 'show'])->name('api.ai.conversations.show');

    // --- Penyedia Jasa: kelola jasa & portofolio ---
    Route::middleware('role:jasa')->prefix('provider')->name('api.provider.')->group(function (): void {
        Route::get('/services', [ProviderServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [ProviderServiceController::class, 'store'])
            ->middleware(['throttle:upload', 'no.restriction'])
            ->name('services.store');
        Route::get('/services/{jasa}', [ProviderServiceController::class, 'show'])->name('services.show');
        Route::patch('/services/{jasa}', [ProviderServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{jasa}', [ProviderServiceController::class, 'archive'])->name('services.archive');
        Route::post('/services/{jasa}/publish', [ProviderServiceController::class, 'publish'])->middleware('no.restriction')->name('services.publish');
        Route::post('/services/{jasa}/photos', [ProviderServiceController::class, 'addPhotos'])
            ->middleware('throttle:upload')
            ->name('services.photos.store');
        Route::delete('/services/{jasa}/photos/{fotoId}', [ProviderServiceController::class, 'deletePhoto'])
            ->whereNumber('fotoId')
            ->name('services.photos.destroy');
        Route::get('/services/{jasa}/stats', [ProviderServiceController::class, 'stats'])->name('services.stats');

        Route::post('/availability', [ProviderServiceController::class, 'setLibur'])->name('availability');

        Route::get('/portfolio', [ProviderServiceController::class, 'portfolioIndex'])->name('portfolio.index');
        Route::post('/portfolio', [ProviderServiceController::class, 'portfolioStore'])
            ->middleware('throttle:upload')
            ->name('portfolio.store');
        Route::delete('/portfolio/{portofolio}', [ProviderServiceController::class, 'portfolioDestroy'])->name('portfolio.destroy');

        // Permintaan masuk & penawaran
        Route::get('/requests', [ProviderOfferController::class, 'availableRequests'])->name('requests.index');
        Route::post('/requests/{permintaan}/offers', [ProviderOfferController::class, 'storeOffer'])->middleware('no.restriction')->name('requests.offers.store');
        Route::get('/offers', [ProviderOfferController::class, 'myOffers'])->name('offers.index');

        // Aksi pesanan oleh penyedia
        Route::post('/orders/{pesanan}/accept', [OrderController::class, 'accept'])->name('orders.accept');
        Route::post('/orders/{pesanan}/reject', [OrderController::class, 'reject'])->name('orders.reject');
        Route::post('/orders/{pesanan}/start', [OrderController::class, 'start'])->name('orders.start');
        Route::post('/orders/{pesanan}/finish', [OrderController::class, 'finish'])
            ->middleware('throttle:upload')
            ->name('orders.finish');

        // Saldo & pencairan
        Route::get('/balance', [PayoutController::class, 'balance'])->name('balance');
        Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
        Route::get('/orders/export', [ProviderExportController::class, 'transactions'])->name('orders.export');
        Route::post('/payouts', [PayoutController::class, 'store'])
            ->middleware(['idempotent', 'no.restriction', 'terms.accepted'])
            ->name('payouts.store');

        Route::post('/reviews/{ulasan}/reply', [ReviewController::class, 'reply'])->name('reviews.reply');
    });

    // --- Penyedia Jasa: verifikasi & rekening pencairan ---
    Route::middleware('role:jasa')->group(function (): void {
        Route::post('/verification', [VerificationController::class, 'store'])
            ->middleware(['throttle:upload', 'terms.accepted', 'no.restriction'])
            ->name('api.verification.store');
        Route::get('/verification/mine', [VerificationController::class, 'mine'])->name('api.verification.mine');

        Route::get('/provider/bank-accounts', [BankAccountController::class, 'index'])->name('api.bank-accounts.index');
        Route::post('/provider/bank-accounts/otp', [BankAccountController::class, 'sendOtp'])
            ->middleware('throttle:otp')
            ->name('api.bank-accounts.otp');
        Route::post('/provider/bank-accounts', [BankAccountController::class, 'store'])
            ->middleware(['throttle:otp', 'terms.accepted'])
            ->name('api.bank-accounts.store');
    });
});

// --- Admin ---
Route::middleware(['auth:sanctum', 'auth.idle', 'role:admin'])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function (): void {
        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{verifikasi}', [AdminVerificationController::class, 'show'])->name('verifications.show');
        Route::post('/verifications/bulk-approve', [AdminVerificationController::class, 'bulkApprove'])->name('verifications.bulk-approve');
        Route::post('/verifications/{verifikasi}/approve', [AdminVerificationController::class, 'approve'])->name('verifications.approve');
        Route::post('/verifications/{verifikasi}/reject', [AdminVerificationController::class, 'reject'])->name('verifications.reject');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{kategori}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{kategori}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/zones', [AdminZoneController::class, 'index'])->name('zones.index');
        Route::post('/zones', [AdminZoneController::class, 'store'])->name('zones.store');
        Route::patch('/zones/{zona}', [AdminZoneController::class, 'update'])->name('zones.update');
        Route::delete('/zones/{zona}', [AdminZoneController::class, 'destroy'])->name('zones.destroy');
        Route::post('/zones/{zona}/meeting-points', [AdminZoneController::class, 'storeMeetingPoint'])->name('zones.meeting-points.store');
        Route::patch('/meeting-points/{titikTemu}', [AdminZoneController::class, 'updateMeetingPoint'])->name('meeting-points.update');
        Route::delete('/meeting-points/{titikTemu}', [AdminZoneController::class, 'destroyMeetingPoint'])->name('meeting-points.destroy');

        Route::get('/users', [UserModerationController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/restrict', [UserModerationController::class, 'restrict'])->name('users.restrict');
        Route::post('/users/{user}/restore', [UserModerationController::class, 'restore'])->name('users.restore');
        Route::get('/users/{user}/status-history', [UserModerationController::class, 'statusHistory'])->name('users.status-history');

        Route::get('/bank-accounts', [AdminBankAccountController::class, 'index'])->name('bank-accounts.index');
        Route::post('/bank-accounts/{rekening}/verify', [AdminBankAccountController::class, 'verify'])->name('bank-accounts.verify');

        Route::get('/services', [ServiceModerationController::class, 'index'])->name('services.index');
        Route::post('/services/{jasa}/hide', [ServiceModerationController::class, 'hide'])->name('services.hide');
        Route::post('/services/{jasa}/restore', [ServiceModerationController::class, 'restore'])->name('services.restore');

        Route::get('/forbidden-services', [ForbiddenRuleController::class, 'index'])->name('forbidden.index');
        Route::post('/forbidden-services', [ForbiddenRuleController::class, 'store'])->name('forbidden.store');
        Route::patch('/forbidden-services/{layananTerlarang}', [ForbiddenRuleController::class, 'update'])->name('forbidden.update');
        Route::delete('/forbidden-services/{layananTerlarang}', [ForbiddenRuleController::class, 'destroy'])->name('forbidden.destroy');

        Route::get('/transactions', [PaymentAdminController::class, 'transactions'])->name('transactions.index');
        Route::get('/reconciliation', [PaymentAdminController::class, 'reconciliationIndex'])->name('reconciliation.index');
        Route::post('/reconciliation/run', [PaymentAdminController::class, 'runReconciliation'])->name('reconciliation.run');
        Route::post('/reconciliation/{rekonsiliasi}/resolve', [PaymentAdminController::class, 'resolveReconciliation'])->name('reconciliation.resolve');
        Route::get('/gateway/health', [PaymentAdminController::class, 'health'])->name('gateway.health');
        Route::post('/orders/{pesanan}/manual-payment', [PaymentAdminController::class, 'manualPayment'])->name('orders.manual-payment');
        Route::post('/refunds/{refund}/settle-shortfall', [PaymentAdminController::class, 'settleRefund'])->name('refunds.settle-shortfall');

        Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
        Route::post('/payouts/{payout}/approve', [AdminPayoutController::class, 'approve'])->name('payouts.approve');
        Route::post('/payouts/{payout}/reject', [AdminPayoutController::class, 'reject'])->name('payouts.reject');

        Route::post('/reviews/{ulasan}/hide', [AdminReviewController::class, 'hide'])->name('reviews.hide');

        Route::get('/disputes', [AdminDisputeController::class, 'index'])->name('disputes.index');
        Route::get('/disputes/{sengketa}', [AdminDisputeController::class, 'show'])->name('disputes.show');
        Route::post('/disputes/{sengketa}/decide', [AdminDisputeController::class, 'decide'])->name('disputes.decide');

        Route::get('/violations', [AdminViolationController::class, 'index'])->name('violations.index');
        Route::post('/violations/{pelanggaran}/review', [AdminViolationController::class, 'review'])->name('violations.review');

        Route::get('/sanctions', [AdminSanctionController::class, 'index'])->name('sanctions.index');
        Route::post('/users/{user}/sanctions', [AdminSanctionController::class, 'manual'])->name('users.sanctions.store');
        Route::get('/users/{user}/sanctions', [AdminSanctionController::class, 'userSanctions'])->name('users.sanctions.index');

        Route::get('/appeals', [AdminAppealController::class, 'index'])->name('appeals.index');
        Route::post('/appeals/{banding}/decide', [AdminAppealController::class, 'decide'])->name('appeals.decide');

        // --- AI CS admin ---
        Route::get('/ai/articles', [AdminAiController::class, 'articles'])->name('ai.articles.index');
        Route::post('/ai/articles', [AdminAiController::class, 'storeArticle'])->name('ai.articles.store');
        Route::patch('/ai/articles/{article}', [AdminAiController::class, 'updateArticle'])->name('ai.articles.update');
        Route::post('/ai/articles/{article}/publish', [AdminAiController::class, 'publishArticle'])->name('ai.articles.publish');
        Route::get('/ai/review', [AdminAiController::class, 'review'])->name('ai.review');
        Route::post('/ai/messages/{message}/flag', [AdminAiController::class, 'flagMessage'])->name('ai.messages.flag');
        Route::get('/ai/topics', [AdminAiController::class, 'topics'])->name('ai.topics.index');
        Route::post('/ai/topics', [AdminAiController::class, 'setTopic'])->name('ai.topics.store');
        Route::get('/ai/escalations', [AdminAiController::class, 'escalations'])->name('ai.escalations.index');
        Route::get('/ai/escalations/{escalation}', [AdminAiController::class, 'showEscalation'])->name('ai.escalations.show');
        Route::post('/ai/escalations/{escalation}/status', [AdminAiController::class, 'updateEscalation'])->name('ai.escalations.status');
        Route::get('/ai/metrics', [AdminAiController::class, 'metrics'])->name('ai.metrics');

        // --- Operasional & laporan ---
        Route::get('/dashboard', [AdminOperationsController::class, 'dashboard'])->name('dashboard');
        Route::get('/settings', [AdminOperationsController::class, 'settingsIndex'])->name('settings.index');
        Route::put('/settings', [AdminOperationsController::class, 'settingsUpdate'])->name('settings.update');
        Route::get('/audit-logs', [AdminOperationsController::class, 'auditLogs'])->name('audit-logs.index');
        Route::get('/reports/summary', [AdminOperationsController::class, 'reportSummary'])->name('reports.summary');

        Route::get('/announcements', [AdminOperationsController::class, 'announcements'])->name('announcements.index');
        Route::post('/announcements', [AdminOperationsController::class, 'storeAnnouncement'])->name('announcements.store');

        Route::get('/contents', [AdminOperationsController::class, 'contents'])->name('contents.index');
        Route::post('/contents', [AdminOperationsController::class, 'upsertContent'])->name('contents.upsert');

        Route::get('/orders/suspicious', [AdminOperationsController::class, 'suspiciousOrders'])->name('orders.suspicious');
        Route::post('/orders/{pesanan}/suspicious', [AdminOperationsController::class, 'flagOrder'])->name('orders.suspicious.flag');

        Route::get('/terms', [AdminOperationsController::class, 'terms'])->name('terms.index');
        Route::post('/terms', [AdminOperationsController::class, 'storeTerms'])->name('terms.store');
        Route::get('/terms/acceptances/export', [AdminOperationsController::class, 'exportAcceptances'])->name('terms.acceptances.export');
        Route::post('/users/{user}/close-account', [AdminOperationsController::class, 'closeAccount'])->name('users.close-account');

        Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
        Route::patch('/vouchers/{voucher}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');
    });
