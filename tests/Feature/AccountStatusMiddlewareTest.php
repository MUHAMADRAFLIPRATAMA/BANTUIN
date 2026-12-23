<?php

declare(strict_types=1);

use App\Enums\UserStatus;

it('menolak token yang masih berlaku setelah akun ditangguhkan', function (string $prefix): void {
    $user = makeUser();
    $token = $user->createToken('audit', ['*'], now()->addMinutes(30));
    $user->forceFill(['status' => UserStatus::Ditangguhkan])->save();

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson($prefix.'/me')
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'ACCOUNT_RESTRICTED');
})->with([
    'canonical' => '/api/v1',
    'legacy' => '/api',
]);

it('tetap mengizinkan akun aktif mengakses profil', function (): void {
    $user = makeUser();
    $token = $user->createToken('audit', ['*'], now()->addMinutes(30));

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->public_id);
});
