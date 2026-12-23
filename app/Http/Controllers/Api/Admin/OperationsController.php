<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Http\Requests\Admin\CloseAccountRequest;
use App\Http\Requests\Admin\StaticContentRequest;
use App\Http\Requests\Admin\TermsVersionRequest;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Resources\PengumumanResource;
use App\Http\Resources\PesananResource;
use App\Jobs\SendAnnouncementNotifications;
use App\Jobs\SendTermsChangeNotifications;
use App\Models\AuditLog;
use App\Models\KontenStatis;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\TermsAcceptance;
use App\Models\TermsVersion;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\LedgerService;
use App\Services\NotificationService;
use App\Services\ReportService;
use App\Services\UserModerationService;
use App\Support\ApiResponse;
use App\Support\Csv;
use App\Support\Settings;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class OperationsController extends Controller
{
    /** @var array<int, string> */
    private const SETTING_KEYS = [
        'platform.commission_percent',
        'platform.mdr_bearer',
        'platform.min_payout',
        'platform.service_fee_percent',
        'platform.payout_requires_admin_approval',
        'platform.suspicious_amount',
        'payments.enabled_methods',
        'ai.daily_conversation_quota',
        'ai.daily_token_budget',
        'ai.monthly_budget_idr',
        'ai.max_conversation_cost_idr',
        'ai.context_messages',
        'retention.ai_transcript_days',
        'retention.inactive_account_days',
        'orders.provider_response_minutes',
        'orders.payment_window_minutes',
        'orders.auto_close_hours',
        'orders.dispute_window_hours',
    ];

    public function __construct(
        private readonly ReportService $reports,
        private readonly AuditLogger $audit,
        private readonly UserModerationService $moderation,
        private readonly LedgerService $ledger,
        private readonly NotificationService $notifications,
    ) {}

    public function dashboard(): JsonResponse
    {
        return ApiResponse::success($this->reports->dashboard(), 'Indikator operasional hari ini.');
    }

    public function settingsIndex(): JsonResponse
    {
        $items = [];

        foreach (self::SETTING_KEYS as $key) {
            $items[$key] = Settings::get($key);
        }

        return ApiResponse::success(['settings' => $items], 'Pengaturan platform.');
    }

    public function settingsUpdate(UpdateSettingsRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        /** @var array<string, mixed> $incoming */
        $incoming = (array) $request->input('settings', []);

        foreach ($incoming as $key => $value) {
            if (! in_array($key, self::SETTING_KEYS, true)) {
                throw BusinessException::validation('Kunci pengaturan tidak dikenal: '.$key);
            }

            $this->validateSetting($key, $value);
        }

        foreach ($incoming as $key => $value) {
            Settings::set($key, $value, $admin->id);
        }

        $this->audit->log('pengaturan.ubah', 'pengaturan', null, null, $incoming, $admin);

        return $this->settingsIndex();
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'aksi' => ['nullable', 'string', 'max:100'],
            'entitas' => ['nullable', 'string', 'max:100'],
            'aktor_id' => ['nullable', 'string', 'max:64'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::query()->with('aktor')->orderByDesc('id');

        if (! empty($filters['aksi'])) {
            $query->whereLike('aksi', '%'.$filters['aksi'].'%');
        }

        if (! empty($filters['entitas'])) {
            $query->where('entitas', $filters['entitas']);
        }

        if (! empty($filters['aktor_id'])) {
            $user = User::query()->where('public_id', $filters['aktor_id'])->first();

            if ($user !== null) {
                $query->where('aktor_id', $user->id);
            }
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 30));

        $items = collect($paginator->items())->map(fn (AuditLog $log): array => [
            'id' => $log->id,
            'aktor' => $log->aktor?->public_id,
            'aksi' => $log->aksi,
            'entitas' => $log->entitas,
            'entitas_id' => $log->entitas_id,
            'data_sebelum' => $log->data_sebelum,
            'data_sesudah' => $log->data_sesudah,
            'waktu' => $log->created_at?->toIso8601String(),
        ])->all();

        return ApiResponse::success($items, 'Jejak audit.', 200, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function reportSummary(Request $request): JsonResponse|Response
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'format' => ['nullable', 'string', 'in:json,csv,pdf'],
        ]);

        $from = CarbonImmutable::parse($filters['dari'] ?? now()->startOfMonth()->toDateString());
        $to = CarbonImmutable::parse($filters['sampai'] ?? now()->toDateString());

        $summary = $this->reports->summary($from, $to);

        return match ($filters['format'] ?? 'json') {
            'csv' => $this->reports->csv($summary),
            'pdf' => $this->reports->pdf($summary),
            default => ApiResponse::success($summary, 'Ringkasan laporan.'),
        };
    }

    public function announcements(Request $request): JsonResponse
    {
        $paginator = Pengumuman::query()
            ->orderByDesc('id')
            ->paginate(min(50, max(1, $request->integer('per_page', 20))));

        return ApiResponse::paginatedCollection($paginator, PengumumanResource::class, 'Daftar pengumuman.');
    }

    public function storeAnnouncement(AnnouncementRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $pengumuman = Pengumuman::create([
            'judul' => (string) $request->string('judul'),
            'isi' => (string) $request->string('isi'),
            'segmen' => (string) $request->string('segmen'),
            'aktif' => true,
            'dibuat_oleh' => $admin->id,
        ]);

        SendAnnouncementNotifications::dispatch($pengumuman->id);

        $this->audit->log('pengumuman.buat', 'pengumuman', $pengumuman->id, null, ['segmen' => $pengumuman->segmen], $admin);

        return ApiResponse::created((new PengumumanResource($pengumuman))->resolve(), 'Pengumuman dikirim ke segmen terkait.');
    }

    public function contents(): JsonResponse
    {
        $items = KontenStatis::query()->orderBy('kunci')->get();

        return ApiResponse::success($items->map(fn (KontenStatis $content): array => [
            'id' => $content->public_id,
            'kunci' => $content->kunci,
            'judul' => $content->judul,
            'versi' => (int) $content->versi,
            'aktif' => (bool) $content->aktif,
        ])->all(), 'Konten statis.');
    }

    public function upsertContent(StaticContentRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $content = KontenStatis::query()->firstOrNew(['kunci' => (string) $request->string('kunci')]);
        $content->fill([
            'kunci' => (string) $request->string('kunci'),
            'judul' => (string) $request->string('judul'),
            'isi_markdown' => (string) $request->string('isi_markdown'),
            'aktif' => (bool) $request->boolean('aktif', true),
            'diubah_oleh' => $admin->id,
        ]);
        $content->versi = ($content->versi ?? 0) + 1;
        $content->save();

        $this->audit->log('konten.ubah', 'konten_statis', $content->id, null, ['kunci' => $content->kunci, 'versi' => $content->versi], $admin);

        return ApiResponse::success([
            'id' => $content->public_id,
            'kunci' => $content->kunci,
            'versi' => (int) $content->versi,
        ], 'Konten statis disimpan.');
    }

    public function suspiciousOrders(Request $request): JsonResponse
    {
        $paginator = Pesanan::query()
            ->with(['jasa', 'penyedia.penyediaProfil', 'user'])
            ->where('ditandai_mencurigakan', true)
            ->orderByDesc('id')
            ->paginate(min(50, max(1, $request->integer('per_page', 20))));

        return ApiResponse::paginatedCollection($paginator, PesananResource::class, 'Pesanan mencurigakan.');
    }

    public function flagOrder(Request $request, Pesanan $pesanan): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $validated = $request->validate([
            'mencurigakan' => ['required', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = (bool) $pesanan->ditandai_mencurigakan;

        $pesanan->forceFill([
            'ditandai_mencurigakan' => (bool) $validated['mencurigakan'],
            'alasan_mencurigakan' => $validated['alasan'] ?? null,
        ])->save();

        $this->audit->log('pesanan.tandai_mencurigakan', 'pesanan', $pesanan->id, ['mencurigakan' => $before], [
            'mencurigakan' => (bool) $validated['mencurigakan'],
            'alasan' => $validated['alasan'] ?? null,
        ], $admin);

        return ApiResponse::success([
            'id' => $pesanan->public_id,
            'ditandai_mencurigakan' => (bool) $pesanan->ditandai_mencurigakan,
        ], 'Penandaan pesanan diperbarui.');
    }

    public function terms(): JsonResponse
    {
        $items = TermsVersion::query()->orderByDesc('berlaku_dari')->get();

        return ApiResponse::success($items->map(fn (TermsVersion $version): array => [
            'id' => $version->public_id,
            'nomor_versi' => $version->nomor_versi,
            'berlaku_dari' => Time::toApi($version->berlaku_dari),
            'ringkasan_perubahan' => $version->ringkasan_perubahan,
        ])->all(), 'Daftar versi S&K.');
    }

    public function storeTerms(TermsVersionRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $berlaku = CarbonImmutable::parse((string) $request->string('berlaku_dari'));
        $hasExisting = TermsVersion::query()->exists();
        $noticeDays = (int) config('kampusjasa.terms.notice_days_before_effective', 7);

        if ($hasExisting && $berlaku->lessThan(now()->addDays($noticeDays))) {
            throw new BusinessException(
                'Versi baru harus berlaku minimal '.$noticeDays.' hari setelah pemberitahuan.',
                'TERMS_NOTICE_TOO_SHORT',
                422,
            );
        }

        $version = TermsVersion::create([
            'nomor_versi' => (string) $request->string('nomor_versi'),
            'berlaku_dari' => $berlaku,
            'ringkasan_perubahan' => (string) $request->string('ringkasan_perubahan'),
            'isi_markdown' => (string) $request->string('isi_markdown'),
            'diterbitkan_oleh' => $admin->id,
        ]);

        SendTermsChangeNotifications::dispatch($version->id);

        $this->audit->log('terms.terbitkan', 'terms_version', $version->id, null, ['nomor_versi' => $version->nomor_versi], $admin);

        return ApiResponse::created([
            'id' => $version->public_id,
            'nomor_versi' => $version->nomor_versi,
            'berlaku_dari' => Time::toApi($version->berlaku_dari),
        ], 'Versi S&K baru diterbitkan dan pemberitahuan dikirim.');
    }

    public function exportAcceptances(Request $request): Response
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'string', 'exists:users,public_id'],
            'nomor_versi' => ['nullable', 'string', 'exists:terms_version,nomor_versi'],
        ]);

        $query = TermsAcceptance::query()->with(['user', 'versi']);

        if (! empty($validated['user_id'])) {
            $user = User::query()->where('public_id', $validated['user_id'])->firstOrFail();
            $query->where('user_id', $user->id);
        }

        if (! empty($validated['nomor_versi'])) {
            $version = TermsVersion::query()->where('nomor_versi', $validated['nomor_versi'])->firstOrFail();
            $query->where('terms_version_id', $version->id);
        }

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, Csv::row(['user_id', 'nama', 'nomor_versi', 'konteks', 'diterima_pada', 'ip', 'user_agent']));

            $query->chunkById(500, function ($acceptances) use ($handle): void {
                foreach ($acceptances as $acceptance) {
                    fputcsv($handle, Csv::row([
                        $acceptance->user?->public_id,
                        $acceptance->user?->nama,
                        $acceptance->versi?->nomor_versi,
                        $acceptance->konteks->value,
                        $acceptance->diterima_pada?->toIso8601String(),
                        $acceptance->ip,
                        $acceptance->user_agent,
                    ]));
                }
            });

            fclose($handle);
        }, 'bukti-persetujuan-snk.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function closeAccount(CloseAccountRequest $request, User $user): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $reason = (string) $request->string('alasan');

        DB::transaction(function () use ($user, $admin, $reason): void {
            $account = $this->ledger->account($user->id);
            $held = $account->saldo_tersedia + $account->saldo_tertahan;

            if ($held > 0) {
                $this->ledger->block($user->id, $held, 'penutupan:'.$user->public_id, 'Penahanan saldo penutupan akun.', true);
            }

            $this->moderation->restrict($user, $admin, UserStatus::Diblokir, $reason, null);
        });

        $this->notifications->notify(
            $user,
            'akun',
            'Akun Ditutup',
            'Akun Anda ditutup. Alasan: '.$reason,
        );

        $this->audit->log('akun.tutup', 'users', $user->id, null, ['alasan' => $reason], $admin);

        return ApiResponse::success(['id' => $user->public_id, 'status' => $user->fresh()->status->value], 'Akun ditutup dan saldo ditahan sampai kewajiban selesai.');
    }

    private function validateSetting(string $key, mixed $value): void
    {
        $valid = match ($key) {
            'platform.commission_percent' => is_numeric($value) && (float) $value >= 5 && (float) $value <= 10,
            'platform.mdr_bearer' => is_string($value) && in_array($value, ['platform', 'penyedia', 'pembeli'], true),
            'platform.min_payout' => is_numeric($value) && (int) $value >= 10000,
            'platform.service_fee_percent' => is_numeric($value) && (float) $value >= 0 && (float) $value <= 10,
            'platform.payout_requires_admin_approval' => is_bool($value) || in_array($value, ['0', '1', 0, 1], false),
            'platform.suspicious_amount' => is_numeric($value) && (int) $value >= 0,
            'payments.enabled_methods' => is_array($value) && array_diff($value, ['va', 'qris', 'ewallet', 'card']) === [],
            'ai.daily_conversation_quota' => is_numeric($value) && (int) $value >= 1 && (int) $value <= 1000,
            'ai.daily_token_budget' => is_numeric($value) && (int) $value >= 0,
            'ai.monthly_budget_idr' => is_numeric($value) && (int) $value >= 0,
            'ai.max_conversation_cost_idr' => is_numeric($value) && (int) $value >= 0,
            'ai.context_messages' => is_numeric($value) && (int) $value >= 4 && (int) $value <= 100,
            'retention.ai_transcript_days' => is_numeric($value) && (int) $value >= 7 && (int) $value <= 365,
            'retention.inactive_account_days' => is_numeric($value) && (int) $value >= 30 && (int) $value <= 3650,
            'orders.provider_response_minutes' => is_numeric($value) && (int) $value >= 5 && (int) $value <= 60,
            'orders.payment_window_minutes' => is_numeric($value) && (int) $value >= 15 && (int) $value <= 240,
            'orders.auto_close_hours' => is_numeric($value) && (int) $value >= 24 && (int) $value <= 168,
            'orders.dispute_window_hours' => is_numeric($value) && (int) $value >= 24 && (int) $value <= 168,
            default => false,
        };

        if (! $valid) {
            throw BusinessException::validation('Nilai pengaturan tidak valid untuk '.$key.'.');
        }
    }
}
