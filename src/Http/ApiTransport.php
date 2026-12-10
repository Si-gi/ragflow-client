<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Http;

use SiGi\Ragflow\Exception\RagflowException;
use SiGi\Ragflow\Stream\EventStreamParser;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * HTTP layer: authentication, base URL, error handling and SSE decoding.
 * Also usable directly to call any RAGFlow endpoint not covered by the clients.
 */
final class ApiTransport
{
    private readonly HttpClientInterface $http;

    public function __construct(
        HttpClientInterface $httpClient,
        string $baseUrl,
        #[\SensitiveParameter] string $apiKey,
        float $timeout = 120,
        bool $verifyPeer = true,
    ) {
        $this->http = $httpClient->withOptions([
            'base_uri' => rtrim($baseUrl, '/').'/',
            'auth_bearer' => $apiKey,
            'timeout' => $timeout,
            'verify_peer' => $verifyPeer,
            'verify_host' => $verifyPeer,
            'headers' => ['Accept' => 'application/json, text/event-stream'],
        ]);
    }

    /**
     * Calls an endpoint and returns the "data" member of the RAGFlow envelope.
     *
     * @param array<string, mixed> $options Symfony HttpClient options (json, query...)
     *
     * @throws RagflowException
     */
    public function request(string $method, string $path, array $options = []): mixed
    {
        try {
            $response = $this->http->request($method, ltrim($path, '/'), $options);
            $this->assertSuccessfulStatus($response);
            $payload = $response->toArray(false);
        } catch (HttpClientException $e) {
            throw new RagflowException('RAGFlow request failed: '.$e->getMessage(), null, null, $e);
        }

        self::assertBusinessSuccess($payload);

        return $payload['data'] ?? null;
    }

    /**
     * POSTs a JSON body and yields every decoded "data:" payload of the event stream.
     *
     * @param array<string, mixed> $body
     *
     * @return \Generator<int, array<mixed>>
     *
     * @throws RagflowException
     */
    public function stream(string $path, array $body): \Generator
    {
        $parser = new EventStreamParser();

        try {
            $response = $this->http->request('POST', ltrim($path, '/'), ['json' => $body, 'buffer' => false]);
            $this->assertSuccessfulStatus($response);

            foreach ($this->http->stream($response) as $chunk) {
                yield from $parser->feed($chunk->getContent());
                if ($parser->isDone()) {
                    $response->cancel();

                    return;
                }
            }
        } catch (HttpClientException $e) {
            throw new RagflowException('RAGFlow request failed: '.$e->getMessage(), null, null, $e);
        }

        yield from $parser->flush();
    }

    /**
     * @param array<mixed> $payload
     *
     * @throws RagflowException
     */
    public static function assertBusinessSuccess(array $payload): void
    {
        $code = $payload['code'] ?? 0;
        if (0 !== (int) $code) {
            throw new RagflowException(\is_string($payload['message'] ?? null) ? $payload['message'] : 'Unknown RAGFlow error.', (int) $code);
        }
    }

    private function assertSuccessfulStatus(ResponseInterface $response): void
    {
        $status = $response->getStatusCode();
        if ($status < 300) {
            return;
        }

        $message = \sprintf('RAGFlow returned HTTP %d.', $status);
        $code = null;
        try {
            $payload = json_decode($response->getContent(false), true);
            if (\is_array($payload) && \is_string($payload['message'] ?? null)) {
                $message .= ' '.$payload['message'];
                $code = isset($payload['code']) ? (int) $payload['code'] : null;
            }
        } catch (HttpClientException) {
        }

        throw new RagflowException($message, $code, $status);
    }
}
