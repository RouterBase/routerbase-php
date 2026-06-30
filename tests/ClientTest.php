<?php

declare(strict_types=1);

require __DIR__ . '/../src/TransportInterface.php';
require __DIR__ . '/../src/Response.php';
require __DIR__ . '/../src/HttpTransport.php';
require __DIR__ . '/../src/Client.php';

use RouterBase\Client;
use RouterBase\Response;
use RouterBase\TransportInterface;

final class FakeTransport implements TransportInterface
{
    /** @var array<int, array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    public function __construct(private Response $response)
    {
    }

    public function request(string $method, string $url, array $headers, ?string $body = null): Response
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];

        return $this->response;
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assertThrows(callable $callback, string $expectedMessage): void
{
    try {
        $callback();
    } catch (Throwable $exception) {
        if (str_contains($exception->getMessage(), $expectedMessage)) {
            return;
        }

        throw new RuntimeException('Unexpected exception message: ' . $exception->getMessage());
    }

    throw new RuntimeException('Expected exception was not thrown.');
}

$transport = new FakeTransport(new Response(200, json_encode([
    'choices' => [
        [
            'message' => [
                'role' => 'assistant',
                'content' => 'Hello',
            ],
        ],
    ],
], JSON_THROW_ON_ERROR)));
$client = new Client('sk-rb-test', transport: $transport);
$response = $client->chatCompletion([
    ['role' => 'user', 'content' => 'Hi'],
]);
$request = $transport->requests[0];
assertSameValue('Hello', $response['choices'][0]['message']['content'], 'chat completion response mismatch');
assertSameValue('POST', $request['method'], 'chat completion method mismatch');
assertSameValue('https://routerbase.com/v1/chat/completions', $request['url'], 'chat completion URL mismatch');
assertSameValue('Bearer sk-rb-test', $request['headers']['Authorization'], 'auth header mismatch');
assertSameValue(Client::DEFAULT_MODEL, json_decode($request['body'] ?? '', true, flags: JSON_THROW_ON_ERROR)['model'], 'default model mismatch');

$modelsTransport = new FakeTransport(new Response(200, json_encode([
    'data' => [
        ['id' => 'google/gemini-2.5-flash'],
    ],
], JSON_THROW_ON_ERROR)));
$modelsClient = new Client('sk-rb-test', transport: $modelsTransport);
$models = $modelsClient->listModels();
assertSameValue('google/gemini-2.5-flash', $models['data'][0]['id'], 'model id mismatch');
assertSameValue('GET', $modelsTransport->requests[0]['method'], 'models method mismatch');
assertSameValue('https://routerbase.com/v1/models', $modelsTransport->requests[0]['url'], 'models URL mismatch');

assertThrows(fn () => new Client(''), 'API key');
assertThrows(fn () => $client->chatCompletion([]), 'messages');

$errorTransport = new FakeTransport(new Response(400, json_encode([
    'error' => ['message' => 'bad request'],
], JSON_THROW_ON_ERROR)));
$errorClient = new Client('sk-rb-test', transport: $errorTransport);
assertThrows(fn () => $errorClient->listModels(), 'bad request');

echo "PHP RouterBase client tests passed.\n";
