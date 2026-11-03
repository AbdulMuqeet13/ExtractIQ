<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WebhookDelivery;
use App\Services\Webhooks\WebhookSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Public endpoint behind each user's test inbox URL.
 */
class ReceiveWebhookController extends Controller
{
    private const array STORED_HEADERS = [
        'content-type',
        'user-agent',
        'x-extractiq-event',
        'x-extractiq-delivery',
        'x-extractiq-timestamp',
        'x-extractiq-signature',
    ];

    public function __invoke(Request $request, string $token, WebhookSigner $signer): JsonResponse
    {
        $user = User::query()->where('webhook_inbox_token', $token)->first();

        if ($user === null) {
            return response()->json(['message' => 'Unknown inbox.'], 404);
        }

        $body = Str::limit($request->getContent(), 65_000, '');

        $user->webhookInboxRequests()->create([
            'headers' => collect(self::STORED_HEADERS)
                ->mapWithKeys(fn (string $name): array => [$name => Str::limit((string) $request->header($name), 500)])
                ->filter()
                ->all(),
            'body' => $body,
            'signature_valid' => $this->verifySignature($request, $user, $body, $signer),
            'ip_address' => $request->ip(),
        ]);

        $keptIds = $user->webhookInboxRequests()
            ->latest()
            ->orderByDesc('id')
            ->limit((int) config('extractiq.webhooks.inbox_retention'))
            ->pluck('id');

        $user->webhookInboxRequests()->whereNotIn('id', $keptIds)->delete();

        return response()->json(['received' => true]);
    }

    /**
     * Check the signature with the secret of the document type that sent it.
     */
    private function verifySignature(Request $request, User $user, string $body, WebhookSigner $signer): ?bool
    {
        $delivery = WebhookDelivery::query()
            ->whereBelongsTo($user)
            ->find((int) $request->header('x-extractiq-delivery'));
        $secret = $delivery?->documentType?->webhook_secret;
        $signature = (string) $request->header('x-extractiq-signature');
        $timestamp = (int) $request->header('x-extractiq-timestamp');

        if ($secret === null || $signature === '' || $timestamp === 0) {
            return null;
        }

        return $signer->verify($body, $secret, $timestamp, $signature);
    }
}
