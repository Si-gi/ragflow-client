<?php

declare(strict_types=1);

namespace SiGi\Ragflow;

use SiGi\Ragflow\Exception\RagflowException;

/**
 * Discovering the chat assistants and agents available with an API key.
 */
interface CatalogClientInterface
{
    /**
     * @param array<string, scalar> $query page, page_size, name, id...
     *
     * @return list<array<string, mixed>>
     *
     * @throws RagflowException
     */
    public function listChats(array $query = []): array;

    /**
     * @param array<string, scalar> $query
     *
     * @return list<array<string, mixed>>
     *
     * @throws RagflowException
     */
    public function listAgents(array $query = []): array;
}
