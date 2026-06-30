<?php

declare(strict_types=1);

namespace RouterBase;

final class Client
{
    public const BASE_URL = 'https://routerbase.com/v1';
    public const DEFAULT_MODEL = 'google/gemini-2.5-flash';

    private string $apiKey;
    private string $baseUrl;
    private TransportInterface $transport;

    public function __construct(?string $apiKey = null, string $baseUrl = self::BASE_URL, ?TransportInterface $transport = null)
    {
        $resolvedApiKey = $apiKey ?: getenv('ROUTERBASE_API_KEY');
        if (!is_string($resolvedApiKey) || $resolvedApiKey === '') {
            throw new \InvalidArgumentException('RouterBase API key is required.');
        }

        $this->apiKey = $resolvedApiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new HttpTransport();
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function chatCompletion(array $messages, string $model = self::DEFAULT_MODEL, array $options = []): array
    {
        if ($messages === []) {
            throw new \InvalidArgumentException('messages must be a non-empty array.');
        }

        return $this->post('/chat/completions', array_merge([
            'model' => $model,
            'messages' => $messages,
        ], $options));
    }

    /**
     * @return array<string, mixed>
     */
    public function listModels(): array
    {
        return $this->request('GET', '/models');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload): array
    {
        return $this->request('POST', $path, $payload);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $body = $payload === null ? null : json_encode($payload, JSON_THROW_ON_ERROR);
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
        ];

        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        $response = $this->transport->request($method, $this->baseUrl . $path, $headers, $body);
        $data = $response->body === '' ? [] : json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            $message = $data['error']['message'] ?? $data['msg'] ?? $response->body;
            throw new \RuntimeException(sprintf('RouterBase request failed (%d): %s', $response->statusCode, $message));
        }

        return is_array($data) ? $data : [];
    }
}
