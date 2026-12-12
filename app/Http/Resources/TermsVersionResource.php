<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TermsVersion;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TermsVersion
 */
class TermsVersionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nomor_versi' => $this->nomor_versi,
            'berlaku_dari' => Time::toApi($this->berlaku_dari),
            'ringkasan_perubahan' => $this->ringkasan_perubahan,
            'isi_markdown' => $this->isi_markdown,
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
