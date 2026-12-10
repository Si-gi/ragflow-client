<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Model;

/**
 * A source document used to build an answer.
 */
final class Reference
{
    public function __construct(
        public readonly ?string $documentId,
        public readonly string $documentName,
        public readonly string $snippet = '',
        public readonly ?float $similarity = null,
        public readonly ?string $url = null,
        public readonly int $chunks = 1,
    ) {
    }

    /**
     * @return array{document_id: ?string, document_name: string, snippet: string, similarity: ?float, url: ?string, chunks: int}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'document_name' => $this->documentName,
            'snippet' => $this->snippet,
            'similarity' => $this->similarity,
            'url' => $this->url,
            'chunks' => $this->chunks,
        ];
    }
}
