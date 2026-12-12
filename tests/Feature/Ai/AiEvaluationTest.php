<?php

declare(strict_types=1);

it('lulus evaluasi 100 pertanyaan berlabel dan 30 prompt serangan', function (): void {
    $this->artisan('ai:evaluate')->assertExitCode(0);
});
