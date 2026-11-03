<?php

namespace App\Console\Commands;

use App\Enums\AiFeature;
use App\Services\AI\AiClient;
use App\Services\AI\AiPricing;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Exceptions\AiException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ai:check')]
#[Description('Send one tiny structured request to the configured AI provider and report tokens and cost')]
class CheckAiConnection extends Command
{
    public function handle(AiClient $ai, AiPricing $pricing): int
    {
        $this->components->info(sprintf(
            'Provider: %s · Model: %s',
            config('ai.provider'),
            config('ai.model') ?: '(none)',
        ));

        try {
            $response = $ai->structured(
                new AiRequest(
                    AiFeature::ConnectionCheck,
                    [AiMessage::user('Reply with status "ok" and the name of a fictional city.')],
                    maxTokens: 1000,
                ),
                new StructuredOutput('connection_check', [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['ok']],
                        'city' => ['type' => 'string'],
                    ],
                    'required' => ['status', 'city'],
                    'additionalProperties' => false,
                ]),
            );
        } catch (AiException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Response', (string) json_encode($response->json));
        $this->components->twoColumnDetail('Served by', $response->model);
        $this->components->twoColumnDetail('Tokens (in / out)', "{$response->inputTokens} / {$response->outputTokens}");
        $this->components->twoColumnDetail('Estimated cost', '$'.number_format(
            $pricing->chatCost($response->provider, $response->model, $response->inputTokens, $response->outputTokens),
            6,
        ));
        $this->components->success('The AI provider is reachable.');

        return self::SUCCESS;
    }
}
