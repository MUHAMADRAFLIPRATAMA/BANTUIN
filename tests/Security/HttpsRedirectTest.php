<?php

declare(strict_types=1);

it('mengalihkan HTTP ke HTTPS saat dipaksa', function (): void {
    config()->set('kampusjasa.security.force_https', true);

    $response = $this->get('/api/categories');

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://');
});
