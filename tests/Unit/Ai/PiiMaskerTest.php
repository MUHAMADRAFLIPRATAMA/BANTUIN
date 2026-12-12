<?php

declare(strict_types=1);

use App\Services\Ai\PiiMasker;

it('menyamarkan telepon, rekening, NIM, dan email', function (): void {
    $masker = new PiiMasker;

    $result = $masker->mask('Hubungi 081234567890, rekening 1234567890, NIM 2012345678, email budi@kampus.ac.id');

    expect($result['masked'])
        ->not->toContain('081234567890')
        ->not->toContain('1234567890')
        ->not->toContain('2012345678')
        ->not->toContain('budi@kampus.ac.id')
        ->toContain('[NOMOR_TELEPON]')
        ->toContain('[NOMOR_REKENING]')
        ->toContain('[NIM]')
        ->toContain('[EMAIL]');

    expect($result['types'])->toContain('telepon')
        ->and($result['types'])->toContain('rekening')
        ->and($result['types'])->toContain('nim')
        ->and($result['types'])->toContain('email');
});
