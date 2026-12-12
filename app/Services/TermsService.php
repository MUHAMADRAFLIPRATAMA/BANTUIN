<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TermsContext;
use App\Exceptions\BusinessException;
use App\Models\TermsAcceptance;
use App\Models\TermsVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Versi S&K dan log persetujuan yang tetap (FR-M01..M04, NFR-26).
 */
final class TermsService
{
    public function current(): ?TermsVersion
    {
        return TermsVersion::terbaru();
    }

    public function requireCurrentVersion(): TermsVersion
    {
        $current = $this->current();

        if ($current === null) {
            throw new BusinessException(
                'Belum ada versi Syarat dan Ketentuan yang berlaku.',
                'TERMS_UNAVAILABLE',
                409,
            );
        }

        return $current;
    }

    public function accept(User $user, TermsVersion $version, TermsContext $context): TermsAcceptance
    {
        if ($version->berlaku_dari->isFuture()) {
            throw new BusinessException(
                'Versi Syarat dan Ketentuan ini belum berlaku.',
                'TERMS_NOT_EFFECTIVE',
                422,
            );
        }

        return DB::transaction(function () use ($user, $version, $context): TermsAcceptance {
            $existing = TermsAcceptance::query()
                ->where('user_id', $user->id)
                ->where('terms_version_id', $version->id)
                ->where('konteks', $context->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return TermsAcceptance::create([
                'user_id' => $user->id,
                'terms_version_id' => $version->id,
                'konteks' => $context,
                'diterima_pada' => now(),
                'ip' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 500),
            ]);
        });
    }

    public function hasAcceptedCurrent(User $user, ?TermsContext $context = null): bool
    {
        $current = $this->current();

        if ($current === null) {
            return false;
        }

        return TermsAcceptance::query()
            ->where('user_id', $user->id)
            ->where('terms_version_id', $current->id)
            ->when($context !== null, fn ($q) => $q->where('konteks', $context->value))
            ->exists();
    }

    public function requireAcceptedCurrent(User $user, ?TermsContext $context = null): void
    {
        if (! $this->hasAcceptedCurrent($user, $context)) {
            $current = $this->current();

            throw new BusinessException(
                'Anda harus menyetujui Syarat dan Ketentuan versi terbaru sebelum melanjutkan.',
                'TERMS_NOT_ACCEPTED',
                409,
                meta: [
                    'terms_version_id' => $current?->public_id,
                    'nomor_versi' => $current?->nomor_versi,
                ],
            );
        }
    }
}
