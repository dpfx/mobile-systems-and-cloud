<?php

namespace Tests\Concerns;

use Anthropic\Client;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Replaces Claude's API with canned HTTP answers. The real SDK sends the
 * requests and reads the answers, but nothing leaves the machine and no real
 * key is needed: tests never call the Claude API.
 */
trait FakesClaude
{
    /**
     * What the app sent to the fake API, one entry per request.
     *
     * @var list<array{request: RequestInterface}>
     */
    protected array $claudeRequests = [];

    /**
     * The fake API answers with these, in order (a Throwable stands for a
     * request that got no answer, e.g. a timeout). An answer can also be a
     * function that returns one, e.g. to answer only after a delay.
     *
     * @param  list<Response|Throwable|callable>  $answers
     */
    protected function fakeClaude(array $answers): void
    {
        config(['services.anthropic.key' => 'test-key']);
        $this->claudeRequests = [];

        $handler = HandlerStack::create(new MockHandler($answers));
        $handler->push(Middleware::history($this->claudeRequests));

        $this->app->instance(Client::class, new Client(
            apiKey: 'test-key',
            requestOptions: [
                'transporter' => new GuzzleClient(['handler' => $handler]),
                'maxRetries' => config('services.anthropic.max_retries'),
            ],
        ));
    }

    /**
     * A successful answer from Claude whose text block holds $text.
     */
    protected function claudeAnswer(string $text, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json', 'request-id' => 'req_test'], json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'test-signature'],
                ['type' => 'text', 'text' => $text],
            ],
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => ['input_tokens' => 420, 'output_tokens' => 85],
        ]));
    }

    /**
     * A suggestion as Claude's JSON answer.
     */
    protected function claudeSuggestion(string $priority = 'high', string $reason = 'Water is damaging the ceiling.'): Response
    {
        return $this->claudeAnswer(json_encode(['priority' => $priority, 'reason' => $reason]));
    }

    /**
     * An error answer from Claude's API, optionally with an error code (such
     * as "enforced_spend_limit_reached") and extra headers.
     *
     * @param  array<string, string>  $headers
     */
    protected function claudeError(int $status, string $type, ?string $errorCode = null, array $headers = []): Response
    {
        $error = ['type' => $type, 'message' => 'Test error.'];
        if ($errorCode !== null) {
            $error['details'] = ['error_code' => $errorCode];
        }

        return new Response($status, ['Content-Type' => 'application/json', 'request-id' => 'req_error', ...$headers], json_encode([
            'type' => 'error',
            'error' => $error,
            'request_id' => 'req_error',
        ]));
    }

    /**
     * The JSON body of the n-th request the app sent.
     *
     * @return array<string, mixed>
     */
    protected function claudeRequestBody(int $index = 0): array
    {
        return json_decode((string) $this->claudeRequests[$index]['request']->getBody(), true);
    }
}
