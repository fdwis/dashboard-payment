<?php

use App\Services\Support\SecretReveal;

test('secret reveal flashes a payload once and removes it after consume', function () {
    $session = $this->app['session']->driver();
    $session->start();

    $reveal = app(SecretReveal::class);
    $reveal->flash('Client Secret', 'top-secret-value', 'Catatan sekali tampil');

    expect($session->has(SecretReveal::SESSION_KEY))->toBeTrue();

    $payload = $reveal->consume();

    expect($payload)->toBe([
        'label' => 'Client Secret',
        'secret' => 'top-secret-value',
        'note' => 'Catatan sekali tampil',
    ]);
    expect($session->has(SecretReveal::SESSION_KEY))->toBeFalse();
    expect($reveal->consume())->toBeNull();
});

test('secret reveal uses a default note and rejects malformed payloads', function () {
    $session = $this->app['session']->driver();
    $session->start();

    $reveal = app(SecretReveal::class);
    $reveal->flash('Signing Key', 'value-with-default-note');

    $payload = $reveal->consume();

    expect($payload['label'])->toBe('Signing Key');
    expect($payload['secret'])->toBe('value-with-default-note');
    expect($payload['note'])->not->toBeEmpty();

    $session->put(SecretReveal::SESSION_KEY, ['label' => 'Broken']);
    expect($reveal->consume())->toBeNull();
    expect($session->has(SecretReveal::SESSION_KEY))->toBeFalse();

    $session->put(SecretReveal::SESSION_KEY, ['secret' => '']);
    expect($reveal->consume())->toBeNull();
});

test('secret reveal can be rendered through the component exactly once', function () {
    $this->app['session']->driver()->start();

    $reveal = app(SecretReveal::class);
    $reveal->flash('Client Secret', 'only-once-secret');

    $payload = $reveal->consume();

    $html = view('components.secret-reveal', $payload)->render();

    expect(substr_count($html, 'only-once-secret'))->toBe(1);
    expect($html)->toContain('Client Secret');
    expect($html)->toContain('data-copy-secret');
});
