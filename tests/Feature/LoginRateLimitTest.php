<?php

declare(strict_types=1);

it('membatasi satu akun meskipun berasal dari IP dan casing email berbeda', function (): void {
    makeUser([
        'email' => 'budi@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);

    $attempts = [
        ['10.0.0.1', 'budi@kampus.ac.id'],
        ['10.0.0.2', 'BUDI@KAMPUS.AC.ID'],
        ['10.0.0.3', 'Budi@Kampus.Ac.Id'],
        ['10.0.0.4', 'budi@kampus.ac.id'],
        ['10.0.0.5', 'BUDI@KAMPUS.AC.ID'],
    ];

    foreach ($attempts as [$ip, $email]) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/auth/login', [
                'email' => $email,
                'password' => 'SalahSekali123!',
            ])->assertUnauthorized();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.6'])
        ->postJson('/api/auth/login', [
            'email' => 'BUDI@KAMPUS.AC.ID',
            'password' => 'PasswordKuat123!',
        ])->assertTooManyRequests();
});
