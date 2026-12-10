<?php

declare(strict_types=1);

namespace SiGi\Ragflow;

use SiGi\Ragflow\Endpoint\ApiVersion;
use SiGi\Ragflow\Http\ApiTransport;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Entry point for plain PHP usage:
 *
 *     $ragflow = Ragflow::create('https://ragflow.example.com', 'ragflow-xxx');
 *     $answer = $ragflow->conversations()->ask(Assistant::chat('chat-id'), 'Hello?');
 *
 * In Symfony, use si-gi/ragflow-bundle and inject the interfaces instead.
 */
final class Ragflow
{
    public function __construct(
        private readonly ConversationClientInterface $conversations,
        private readonly CatalogClientInterface $catalog,
        private readonly ApiTransport $transport,
    ) {
    }

    public static function create(
        string $baseUrl,
        #[\SensitiveParameter] string $apiKey,
        ApiVersion $version = ApiVersion::V1,
        ?HttpClientInterface $httpClient = null,
        float $timeout = 120,
        bool $verifyPeer = true,
        bool $hideReasoning = true,
    ): self {
        if (!$httpClient instanceof HttpClientInterface) {
            if (!class_exists(HttpClient::class)) {
                throw new \LogicException('Pass an HttpClientInterface or run "composer require symfony/http-client".');
            }
            $httpClient = HttpClient::create();
        }

        $transport = new ApiTransport($httpClient, $baseUrl, $apiKey, $timeout, $verifyPeer);
        $endpoints = $version->endpoints();

        return new self(
            new ConversationClient($transport, $endpoints, $hideReasoning),
            new CatalogClient($transport, $endpoints),
            $transport,
        );
    }

    public function conversations(): ConversationClientInterface
    {
        return $this->conversations;
    }

    public function catalog(): CatalogClientInterface
    {
        return $this->catalog;
    }

    /** Low-level access, to call any endpoint (retrieval, datasets...). */
    public function transport(): ApiTransport
    {
        return $this->transport;
    }
}
