<?php

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhook;
use App\Models\DocumentType;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookInboxRequest;
use App\Services\Webhooks\WebhookSigner;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

describe('settings', function () {
    it('saves the url and creates a signing secret', function () {
        $documentType = DocumentType::factory()->create();

        $this->actingAs($documentType->user)
            ->put(route('document-types.webhook.update', $documentType), ['webhook_enabled' => true, 'webhook_url' => 'https://erp.example.test/hooks'])
            ->assertRedirect()
            ->assertInertiaFlash('toast.message', 'Webhook settings saved.');

        expect($documentType->refresh())
            ->webhook_enabled->toBeTrue()
            ->webhook_url->toBe('https://erp.example.test/hooks')
            ->webhook_secret->toStartWith('whsec_');
    });

    it('keeps the existing secret when settings change', function () {
        $documentType = DocumentType::factory()->create(['webhook_secret' => 'whsec_existing']);

        $this->actingAs($documentType->user)->put(route('document-types.webhook.update', $documentType), ['webhook_enabled' => false]);

        expect($documentType->refresh()->webhook_secret)->toBe('whsec_existing');
    });

    it('stores the secret encrypted', function () {
        $documentType = DocumentType::factory()->create(['webhook_secret' => 'whsec_plain']);

        expect(DocumentType::query()->whereKey($documentType->id)->toBase()->value('webhook_secret'))->not->toContain('whsec_plain');
    });

    it('requires a url when enabled', function () {
        $documentType = DocumentType::factory()->create();

        $this->actingAs($documentType->user)
            ->put(route('document-types.webhook.update', $documentType), ['webhook_enabled' => true, 'webhook_url' => ''])
            ->assertSessionHasErrors(['webhook_url' => 'Enter the URL that should receive approved documents.']);
    });

    it('rejects internal addresses in demo mode', function () {
        config(['extractiq.webhooks.block_private_networks' => true]);
        $documentType = DocumentType::factory()->create();

        $this->actingAs($documentType->user)
            ->put(route('document-types.webhook.update', $documentType), ['webhook_enabled' => true, 'webhook_url' => 'http://10.1.2.3/admin'])
            ->assertSessionHasErrors(['webhook_url' => 'Webhooks can only be sent to public internet addresses.']);
    });

    it('rotates the signing secret', function () {
        $documentType = DocumentType::factory()->create(['webhook_secret' => 'whsec_old']);

        $this->actingAs($documentType->user)->post(route('document-types.webhook.secret', $documentType))->assertRedirect();

        expect($documentType->refresh()->webhook_secret)->not->toBe('whsec_old')->toStartWith('whsec_');
    });

    it('hides other workspaces\' document types', function () {
        $documentType = DocumentType::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('document-types.webhook.update', $documentType), ['webhook_enabled' => true, 'webhook_url' => 'https://evil.example.test'])
            ->assertNotFound();

        expect($documentType->refresh()->webhook_url)->toBeNull();
    });
});

describe('sending', function () {
    beforeEach(fn () => Queue::fake());

    it('queues a signed delivery when a document is approved', function () {
        $document = reviewableInvoice(values: ['subtotal' => 1000.0, 'total' => 1210.0]);
        $document->documentType->forceFill(['webhook_enabled' => true, 'webhook_url' => 'https://erp.example.test/hooks', 'webhook_secret' => 'whsec_x'])->save();

        $this->actingAs($document->user)->post(route('documents.approve', $document))->assertSessionHasNoErrors();

        $delivery = WebhookDelivery::query()->sole();
        expect($delivery)
            ->event->toBe('document.approved')
            ->document_id->toBe($document->id)
            ->url->toBe('https://erp.example.test/hooks')
            ->and($delivery->payload['document']['data']['invoice_number'])->toBe('INV-20931')
            ->and($delivery->payload['document']['approved_by'])->toBe($document->user->name);
        Queue::assertPushed(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->delivery->is($delivery));
    });

    it('sends nothing for a type without a webhook', function () {
        $document = reviewableInvoice(values: ['subtotal' => 1000.0, 'total' => 1210.0]);

        $this->actingAs($document->user)->post(route('documents.approve', $document));

        expect(WebhookDelivery::query()->count())->toBe(0);
        Queue::assertNotPushed(DeliverWebhook::class);
    });

    it('queues a test delivery with a sample payload', function () {
        $documentType = DocumentType::factory()->create(['webhook_url' => 'https://erp.example.test/hooks', 'webhook_secret' => 'whsec_x']);

        $this->actingAs($documentType->user)->post(route('document-types.webhook.test', $documentType))->assertRedirect();

        expect(WebhookDelivery::query()->sole())
            ->event->toBe('webhook.test')
            ->document_id->toBeNull();
        Queue::assertPushed(DeliverWebhook::class);
    });

    it('retries a failed delivery from the start', function () {
        $delivery = WebhookDelivery::factory()->create(['status' => WebhookDeliveryStatus::Failed]);
        $delivery->forceFill(['attempts' => 4, 'error_message' => 'HTTP 500'])->save();

        $this->actingAs($delivery->user)->post(route('webhooks.retry', $delivery))->assertRedirect();

        expect($delivery->refresh())
            ->status->toBe(WebhookDeliveryStatus::Pending)
            ->attempts->toBe(0)
            ->error_message->toBeNull();
        Queue::assertPushed(DeliverWebhook::class);
    });

    it('only retries failed deliveries', function () {
        $delivery = WebhookDelivery::factory()->create(['status' => WebhookDeliveryStatus::Succeeded]);

        $this->actingAs($delivery->user)->post(route('webhooks.retry', $delivery))->assertForbidden();
    });

    it('hides other workspaces\' deliveries', function () {
        $delivery = WebhookDelivery::factory()->create(['status' => WebhookDeliveryStatus::Failed]);

        $this->actingAs(User::factory()->create())->post(route('webhooks.retry', $delivery))->assertNotFound();
    });
});

describe('delivery log', function () {
    it('lists only the user\'s deliveries', function () {
        $user = User::factory()->create();
        WebhookDelivery::factory()->for($user)->count(2)->create();
        WebhookDelivery::factory()->create();

        $this->actingAs($user)
            ->get(route('webhooks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('webhooks/index')->has('deliveries.data', 2)->where('hasPending', true));
    });
});

describe('test inbox', function () {
    it('records incoming requests and verifies their signature', function () {
        $documentType = DocumentType::factory()->create(['webhook_secret' => 'whsec_inbox']);
        $delivery = WebhookDelivery::factory()->create(['user_id' => $documentType->user_id, 'document_type_id' => $documentType->id]);
        $token = $documentType->user->webhookInboxToken();
        $body = '{"event":"document.approved"}';
        $timestamp = now()->getTimestamp();

        $this->call('POST', route('webhook-inbox.receive', $token), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_EXTRACTIQ_EVENT' => 'document.approved',
            'HTTP_X_EXTRACTIQ_DELIVERY' => (string) $delivery->id,
            'HTTP_X_EXTRACTIQ_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_EXTRACTIQ_SIGNATURE' => app(WebhookSigner::class)->sign($body, 'whsec_inbox', $timestamp),
        ], $body)->assertOk()->assertJson(['received' => true]);

        $received = WebhookInboxRequest::query()->sole();
        expect($received)
            ->user_id->toBe($documentType->user_id)
            ->body->toBe($body)
            ->signature_valid->toBeTrue()
            ->and($received->headers['x-extractiq-event'])->toBe('document.approved');
    });

    it('flags a tampered body', function () {
        $documentType = DocumentType::factory()->create(['webhook_secret' => 'whsec_inbox']);
        $delivery = WebhookDelivery::factory()->create(['user_id' => $documentType->user_id, 'document_type_id' => $documentType->id]);
        $timestamp = now()->getTimestamp();

        $this->call('POST', route('webhook-inbox.receive', $documentType->user->webhookInboxToken()), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_EXTRACTIQ_DELIVERY' => (string) $delivery->id,
            'HTTP_X_EXTRACTIQ_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_EXTRACTIQ_SIGNATURE' => app(WebhookSigner::class)->sign('{"total":1}', 'whsec_inbox', $timestamp),
        ], '{"total":9999}');

        expect(WebhookInboxRequest::query()->sole()->signature_valid)->toBeFalse();
    });

    it('returns 404 for an unknown inbox', function () {
        $this->postJson(route('webhook-inbox.receive', 'not-a-real-token'), ['x' => 1])->assertNotFound();

        expect(WebhookInboxRequest::query()->count())->toBe(0);
    });

    it('keeps only the most recent requests', function () {
        config(['extractiq.webhooks.inbox_retention' => 3]);
        $user = User::factory()->create();

        foreach (range(1, 5) as $number) {
            $this->postJson(route('webhook-inbox.receive', $user->webhookInboxToken()), ['n' => $number]);
        }

        expect($user->webhookInboxRequests()->orderBy('id')->pluck('body')->all())->toBe(['{"n":3}', '{"n":4}', '{"n":5}']);
    });

    it('shows the inbox url and received requests to its owner', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('webhooks.inbox'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('webhooks/inbox')
                ->where('inboxUrl', route('webhook-inbox.receive', $user->fresh()->webhook_inbox_token)));
    });
});
