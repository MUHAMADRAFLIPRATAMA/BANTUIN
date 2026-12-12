<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\SendBankOtpRequest;
use App\Http\Requests\Provider\StoreBankAccountRequest;
use App\Http\Resources\RekeningPenyediaResource;
use App\Models\RekeningPenyedia;
use App\Models\User;
use App\Services\BankAccountService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function __construct(private readonly BankAccountService $accounts) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = RekeningPenyedia::query()
            ->where('penyedia_id', $user->id)
            ->orderByDesc('aktif')
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            RekeningPenyediaResource::collection($items)->resolve(),
            'Daftar rekening pencairan.',
        );
    }

    public function sendOtp(SendBankOtpRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->accounts->sendOtp($user, (string) $request->string('kanal'));

        return ApiResponse::success(null, 'Kode verifikasi telah dikirim untuk mengubah rekening pencairan.');
    }

    public function store(StoreBankAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rekening = $this->accounts->store($user, [
            'bank' => (string) $request->string('bank'),
            'nomor' => (string) $request->string('nomor'),
            'nama_pemilik' => (string) $request->string('nama_pemilik'),
            'kanal' => (string) $request->string('kanal'),
            'otp' => (string) $request->string('otp'),
        ]);

        return ApiResponse::created(
            (new RekeningPenyediaResource($rekening))->resolve(),
            'Rekening pencairan diajukan dan menunggu konfirmasi admin.',
        );
    }
}
