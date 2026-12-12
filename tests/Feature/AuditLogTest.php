<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

it('menulis jejak audit dan menolak perubahan', function (): void {
    $log = app(AuditLogger::class)->log(
        aksi: 'test.aksi',
        entitas: 'users',
        entitasId: 1,
        before: ['status' => 'aktif', 'password' => 'rahasia'],
        after: ['status' => 'ditangguhkan'],
    );

    expect($log->exists)->toBeTrue()
        ->and($log->data_sebelum['password'])->toBe('***')
        ->and(AuditLog::count())->toBe(1);

    expect(fn () => $log->update(['aksi' => 'diubah']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);

    // Aturan basis data juga menolak perubahan langsung.
    DB::table('audit_log')->where('id', $log->id)->update(['aksi' => 'diubah']);
    DB::table('audit_log')->where('id', $log->id)->delete();

    expect(AuditLog::first()->aksi)->toBe('test.aksi');
});
