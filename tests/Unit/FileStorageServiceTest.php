<?php

declare(strict_types=1);

use App\Exceptions\BusinessException;
use App\Services\FileStorageService;

it('mengizinkan disk lokal yang privat', function (): void {
    config()->set('kampusjasa.uploads.disk', 'local');

    expect(app(FileStorageService::class)->disk())->toBe('local');
});

it('menolak disk publik sebelum berkas disimpan', function (): void {
    config()->set('kampusjasa.uploads.disk', 'public');

    try {
        app(FileStorageService::class)->disk();
        $this->fail('Disk publik seharusnya ditolak.');
    } catch (BusinessException $exception) {
        expect($exception->errorCode())->toBe('UPLOAD_DISK_PRIVATE_REQUIRED')
            ->and($exception->httpStatus())->toBe(500);
    }
});

it('menolak S3 yang memiliki visibilitas atau URL publik', function (): void {
    config()->set('kampusjasa.uploads.disk', 's3');
    config()->set('filesystems.disks.s3.visibility', 'public');
    config()->set('filesystems.disks.s3.url', 'https://cdn.example.test');

    expect(fn () => app(FileStorageService::class)->disk())
        ->toThrow(BusinessException::class, 'Disk unggahan harus bersifat privat.');
});
