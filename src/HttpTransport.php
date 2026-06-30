<?php

declare(strict_types=1);

namespace RouterBase;

final class HttpTransport implements TransportInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function request(string $method, string $url, array $headers, ?string $body = null): Response
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headerLines),
                'content' => $body ?? '',
                'ignore_errors' => true,
                'timeout' => 60,
            ],
        ]);

        $responseBody = file_get_contents($url, false, $context);
        if ($responseBody === false) {
            throw new \RuntimeException('RouterBase HTTP request failed.');
        }

        $statusCode = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches) === 1) {
                $statusCode = (int) $matches[1];
                break;
            }
        }

        return new Response($statusCode, $responseBody);
    }
}
