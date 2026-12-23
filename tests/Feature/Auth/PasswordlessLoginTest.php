<?php

declare(strict_types=1);

it('menolak login akun passwordless dengan respons kredensial generik', function (): void {
    makeUser([
        'email' => 'google-only-login@kampus.ac.id',
        'password_hash' => null,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'google-only-login@kampus.ac.id',
        'password' => 'PasswordApaSaja123!',
    ])->assertUnauthorized()
        ->assertJsonPath('code', 'INVALID_CREDENTIALS');
});
