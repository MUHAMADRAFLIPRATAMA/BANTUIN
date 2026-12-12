<?php

declare(strict_types=1);

it('melaporkan status layanan', function (): void {
    $response = $this->getJson('/api/health');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'ok')
        ->assertJsonPath('data.checks.database', true);
});
