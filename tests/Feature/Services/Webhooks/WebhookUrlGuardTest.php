<?php

use App\Services\Webhooks\WebhookUrlGuard;

it('requires an http or https url', function (string $url) {
    expect(app(WebhookUrlGuard::class)->problemWith($url))->toBe('Enter a full http:// or https:// URL.');
})->with(['ftp://files.example.test/hook', 'erp.example.test/hook', 'javascript:alert(1)']);

it('rejects credentials in the url', function () {
    expect(app(WebhookUrlGuard::class)->problemWith('https://admin:secret@erp.example.test/hook'))
        ->toBe('Webhook URLs cannot contain a username or password.');
});

it('blocks private and reserved addresses when protection is on', function (string $url) {
    config(['extractiq.webhooks.block_private_networks' => true, 'app.url' => 'https://demo.extractiq.test']);

    expect(app(WebhookUrlGuard::class)->problemWith($url))->toBe('Webhooks can only be sent to public internet addresses.');
})->with([
    'loopback' => ['http://127.0.0.1:6379/'],
    'private range' => ['http://10.0.0.5/hook'],
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data'],
    'ipv6 loopback' => ['http://[::1]/hook'],
    'localhost name' => ['http://localhost:8000/hook'],
]);

it('allows public addresses and the app\'s own host', function (string $url) {
    config(['extractiq.webhooks.block_private_networks' => true, 'app.url' => 'http://localhost:8000']);

    expect(app(WebhookUrlGuard::class)->problemWith($url))->toBeNull();
})->with(['https://93.184.215.14/hook', 'http://localhost:8000/webhook-inbox/abc']);

it('allows private addresses when protection is off', function () {
    config(['extractiq.webhooks.block_private_networks' => false]);

    expect(app(WebhookUrlGuard::class)->problemWith('http://10.0.0.5/hook'))->toBeNull();
});
