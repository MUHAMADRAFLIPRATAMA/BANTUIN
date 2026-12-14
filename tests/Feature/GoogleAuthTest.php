<?php

declare(strict_types=1);

use Laravel\Socialite\Facades\Socialite;

it('redirects to Google OAuth', function (): void {
    Socialite::fake('google');

    $this->get('/api/v1/auth/google/redirect')
        ->assertRedirect()
        ->assertRedirectContains('accounts.google.com');
});
