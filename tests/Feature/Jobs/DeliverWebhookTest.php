<?php

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhook;
use App\Models\DocumentType;
use App\Models\WebhookDelivery;
use App\Services\Webhooks\WebhookSigner;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function pendingDelivery(array $attributes = []): WebhookDelivery
{
    $documentType = DocumentType::factory()->create([
        'webhook_enabled' => true,
        'webhook_url' => 'https://erp.example.test/hooks',
        'webhook_secret' => 'whsec_test_secret',
    ]);

    return WebhookDelivery::factory()->create([
        'user_id' => $documentType->user_id,
        'document_type_id' => $documentType->id,
        'url' => 'https://erp.example.test/hooks',
        'payload' => ['event' => 'document.approved', 'document' => ['id' => 7, 'data' => ['total' => 1260.0]]],
        ...$attributes,
    ]);
}

it('posts a signed payload and records the response', function () {
    Http::fake(['erp.example.test/*' => Http::response(['ok' => true], 202)]);
    $delivery = pendingDelivery();

    DeliverWebhook::dispatchSync($delivery);

    expect($delivery->refresh())
        ->status->toBe(WebhookDeliveryStatus::Succeeded)
        ->attempts->toBe(1)
        ->response_status->toBe(202)
        ->response_body->toBe('{"ok":true}')
        ->delivered_at->not->toBeNull();
    Http::assertSent(fn (Request $request) => $request->url() === 'https://erp.example.test/hooks'
        && $request->hasHeader('X-ExtractIQ-Event', 'document.approved')
        && $request->hasHeader('X-ExtractIQ-Delivery', (string) $delivery->id)
        && app(WebhookSigner::class)->verify(
            $request->body(),
            'whsec_test_secret',
            (int) $request->header('X-ExtractIQ-Timestamp')[0],
            $request->header('X-ExtractIQ-Signature')[0],
        )
        && json_decode($request->body(), true)['document']['data']['total'] === 1260);
});

it('schedules a retry when the receiver fails', function () {
    $this->freezeSecond();
    Http::fake(['*' => Http::response('Service Unavailable', 503)]);
    $delivery = pendingDelivery();

    (new DeliverWebhook($delivery))->handle(app(WebhookSigner::class), app(WebhookUrlGuard::class));

    expect($delivery->refresh())
        ->status->toBe(WebhookDeliveryStatus::Pending)
        ->attempts->toBe(1)
        ->response_status->toBe(503)
        ->error_message->toBe('Receiver responded with HTTP 503.')
        ->next_retry_at->toEqual(now()->addMinute());
});

it('gives up after the last scheduled retry', function () {
    Http::fake(['*' => Http::response('Nope', 500)]);
    $delivery = pendingDelivery(['attempts' => 3]);

    (new DeliverWebhook($delivery))->handle(app(WebhookSigner::class), app(WebhookUrlGuard::class));

    expect($delivery->refresh())
        ->status->toBe(WebhookDeliveryStatus::Failed)
        ->attempts->toBe(4)
        ->next_retry_at->toBeNull();
});

it('refuses to send to a blocked address', function () {
    config(['extractiq.webhooks.block_private_networks' => true, 'app.url' => 'https://demo.extractiq.test']);
    Http::fake();
    $delivery = pendingDelivery(['url' => 'http://169.254.169.254/latest/meta-data']);

    DeliverWebhook::dispatchSync($delivery);

    expect($delivery->refresh())
        ->status->toBe(WebhookDeliveryStatus::Failed)
        ->error_message->toBe('Blocked: Webhooks can only be sent to public internet addresses.');
    Http::assertNothingSent();
});

it('fails when the document type no longer has a secret', function () {
    Http::fake();
    $delivery = pendingDelivery();
    $delivery->documentType->forceFill(['webhook_secret' => null])->save();

    DeliverWebhook::dispatchSync($delivery->refresh());

    expect($delivery->refresh()->status)->toBe(WebhookDeliveryStatus::Failed);
    Http::assertNothingSent();
});
