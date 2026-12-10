<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Model;

/**
 * Normalized streaming event, whatever the RAGFlow endpoint or version.
 *
 *  - delta:   $content must be appended to the answer
 *  - replace: $content is the whole answer (the server rewrote previous text)
 *  - done:    end of the answer; $content is the full answer
 */
final class StreamEvent
{
    public const DELTA = 'delta';
    public const REPLACE = 'replace';
    public const DONE = 'done';

    /**
     * @param list<Reference> $references
     */
    public function __construct(
        public readonly string $type,
        public readonly string $content = '',
        public readonly ?string $sessionId = null,
        public readonly array $references = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if (self::DONE !== $this->type) {
            return ['content' => $this->content];
        }

        return [
            'session_id' => $this->sessionId,
            'answer' => $this->content,
            'references' => array_map(static fn (Reference $r): array => $r->toArray(), $this->references),
        ];
    }
}
