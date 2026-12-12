<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compliance\ReportViolationRequest;
use App\Http\Resources\PelanggaranResource;
use App\Models\Pelanggaran;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ViolationReportController extends Controller
{
    public function __construct(
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function store(ReportViolationRequest $request): JsonResponse
    {
        /** @var User $reporter */
        $reporter = $request->user();

        $terlapor = User::query()->where('public_id', (string) $request->string('terlapor_id'))->firstOrFail();

        $bukti = 'Laporan oleh '.$reporter->nama.': '.$request->string('uraian');

        if ($request->hasFile('bukti')) {
            $path = $this->files->storeDocument(
                $request->file('bukti'),
                'violations/'.$terlapor->public_id,
                (int) config('kampusjasa.uploads.dispute_file_max_kb', 10240),
            );
            $bukti .= ' | Lampiran: '.$path;
        }

        $pelanggaran = Pelanggaran::create([
            'user_id' => $terlapor->id,
            'jenis' => (string) $request->string('kategori'),
            'tingkat' => 'ringan',
            'bukti' => $bukti,
            'sumber' => 'laporan',
            'status' => 'menunggu',
        ]);

        $this->notifications->notify(
            $terlapor,
            'pelanggaran',
            'Laporan Pelanggaran',
            'Sebuah laporan pelanggaran diterima dan akan ditinjau admin.',
            ['pelanggaran_id' => $pelanggaran->public_id],
        );

        $this->audit->log('pelanggaran.laporan', 'pelanggaran', $pelanggaran->id, null, [
            'pelapor_id' => $reporter->id,
            'kategori' => $pelanggaran->jenis,
        ], $reporter);

        return ApiResponse::created(
            (new PelanggaranResource($pelanggaran->load('user')))->resolve(),
            'Laporan pelanggaran diterima dan masuk antrean admin.',
        );
    }
}
