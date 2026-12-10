<?php

declare(strict_types=1);

namespace SiGi\Ragflow;

use SiGi\Ragflow\Endpoint\EndpointsInterface;
use SiGi\Ragflow\Http\ApiTransport;

final class CatalogClient implements CatalogClientInterface
{
    public function __construct(
        private readonly ApiTransport $transport,
        private readonly EndpointsInterface $endpoints,
    ) {
    }

    public function listChats(array $query = []): array
    {
        return $this->extractList($this->transport->request('GET', $this->endpoints->chats(), ['query' => $query]), 'chats');
    }

    public function listAgents(array $query = []): array
    {
        return $this->extractList($this->transport->request('GET', $this->endpoints->agents(), ['query' => $query]), 'canvas');
    }

    /**
     * RAGFlow 1.0 wraps lists ({"chats": [...], "total": n}), 0.x returns them directly.
     *
     * @return list<array<string, mixed>>
     */
    private function extractList(mixed $data, string $key): array
    {
        $list = \is_array($data) && \is_array($data[$key] ?? null) ? $data[$key] : $data;
        if (!\is_array($list)) {
            return [];
        }

        return array_values(array_filter($list, \is_array(...)));
    }
}
