<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Model;

final class ChatAnswer
{
    /**
     * @param list<Reference> $references
     */
    public function __construct(
        public readonly string $answer,
        public readonly ?string $sessionId,
        public readonly array $references = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'answer' => $this->answer,
            'session_id' => $this->sessionId,
            'references' => array_map(static fn (Reference $r): array => $r->toArray(), $this->references),
        ];
    }
}
