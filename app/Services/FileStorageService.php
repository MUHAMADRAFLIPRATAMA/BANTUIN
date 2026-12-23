<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Unggahan berkas: validasi MIME sebenarnya, batas ukuran, re-encode gambar
 * untuk membuang EXIF/payload tersembunyi, nama acak, disk privat, signed URL
 * (NFR-10, NFR-15).
 */
final class FileStorageService
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'jpg',
        'image/webp' => 'jpg',
    ];

    private const DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'jpg',
        'image/webp' => 'jpg',
    ];

    public function disk(): string
    {
        $disk = (string) config('kampusjasa.uploads.disk', 'local');
        $config = (array) config('filesystems.disks.'.$disk, []);
        $isPrivate = $disk === 'local'
            || ($disk === 's3' && ($config['visibility'] ?? 'private') !== 'public' && empty($config['url']));

        if (! $isPrivate) {
            throw new BusinessException(
                'Disk unggahan harus bersifat privat.',
                'UPLOAD_DISK_PRIVATE_REQUIRED',
                500,
            );
        }

        return $disk;
    }

    public function storeImage(UploadedFile $file, string $folder, int $maxKb, int $maxDimension = 1600): string
    {
        $this->assertSize($file, $maxKb);

        $mime = $this->detectMime($file);

        if (! array_key_exists($mime, self::IMAGE_MIMES)) {
            throw new BusinessException('Berkas harus berupa gambar JPG, PNG, atau WEBP.', 'UPLOAD_INVALID_TYPE', 422);
        }

        $path = $this->randomPath($folder, 'jpg');

        $manager = new ImageManager(new Driver);
        $image = $manager->decodePath($file->getRealPath());

        if ($image->width() > $maxDimension || $image->height() > $maxDimension) {
            $image->scaleDown(width: $maxDimension, height: $maxDimension);
        }

        $encoded = (string) $image->encodeUsingFormat(Format::JPEG, quality: 85);

        if (! Storage::disk($this->disk())->put($path, $encoded)) {
            throw new BusinessException('Gagal menyimpan berkas.', 'UPLOAD_FAILED', 500);
        }

        return $path;
    }

    public function storeSquareImage(UploadedFile $file, string $folder, int $maxKb, int $size = 512): string
    {
        $this->assertSize($file, $maxKb);

        $mime = $this->detectMime($file);

        if (! array_key_exists($mime, self::IMAGE_MIMES)) {
            throw new BusinessException('Berkas harus berupa gambar JPG, PNG, atau WEBP.', 'UPLOAD_INVALID_TYPE', 422);
        }

        $path = $this->randomPath($folder, 'jpg');

        $manager = new ImageManager(new Driver);
        $image = $manager->decodePath($file->getRealPath());
        $image->cover($size, $size);

        $encoded = (string) $image->encodeUsingFormat(Format::JPEG, quality: 85);

        if (! Storage::disk($this->disk())->put($path, $encoded)) {
            throw new BusinessException('Gagal menyimpan berkas.', 'UPLOAD_FAILED', 500);
        }

        return $path;
    }

    public function storeDocument(UploadedFile $file, string $folder, int $maxKb): string
    {
        $this->assertSize($file, $maxKb);

        $mime = $this->detectMime($file);

        if (! array_key_exists($mime, self::DOCUMENT_MIMES)) {
            throw new BusinessException('Berkas harus berupa PDF atau gambar.', 'UPLOAD_INVALID_TYPE', 422);
        }

        if ($mime !== 'application/pdf') {
            return $this->storeImage($file, $folder, $maxKb);
        }

        $path = $this->randomPath($folder, 'pdf');

        if (! Storage::disk($this->disk())->put($path, $file->get())) {
            throw new BusinessException('Gagal menyimpan berkas.', 'UPLOAD_FAILED', 500);
        }

        return $path;
    }

    public function signedUrl(?string $path, ?int $ttlMinutes = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $ttl = $ttlMinutes ?? (int) config('kampusjasa.uploads.signed_url_ttl_minutes', 10);

        try {
            return Storage::disk($this->disk())->temporaryUrl($path, now()->addMinutes($ttl));
        } catch (\Throwable) {
            return null;
        }
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk($this->disk())->delete($path);
    }

    private function assertSize(UploadedFile $file, int $maxKb): void
    {
        if (! $file->isValid()) {
            throw new BusinessException('Unggahan berkas gagal.', 'UPLOAD_INVALID', 422);
        }

        if ($file->getSize() > $maxKb * 1024) {
            throw new BusinessException(
                sprintf('Ukuran berkas maksimal %d MB.', intdiv($maxKb, 1024)),
                'UPLOAD_TOO_LARGE',
                422,
            );
        }
    }

    private function detectMime(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new BusinessException('Berkas tidak dapat dibaca.', 'UPLOAD_INVALID', 422);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);

        return is_string($mime) ? $mime : '';
    }

    private function randomPath(string $folder, string $extension): string
    {
        return trim($folder, '/').'/'.Str::ulid()->toBase32().'.'.$extension;
    }
}
