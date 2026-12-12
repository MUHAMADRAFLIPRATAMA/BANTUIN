<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Models\User;
use App\Services\AccountAnonymizer;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function __construct(private readonly AccountAnonymizer $anonymizer) {}

    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $request->string('password'), $user->password_hash)) {
            return ApiResponse::error('Kata sandi tidak sesuai.', 422, 'INVALID_PASSWORD', [
                'password' => ['Kata sandi tidak sesuai.'],
            ]);
        }

        $this->anonymizer->anonymize($user);

        return ApiResponse::success(null, 'Akun telah dinonaktifkan dan data pribadi dianonimkan.');
    }
}
