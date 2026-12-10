<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Model;

/**
 * Identifies a RAGFlow chat assistant or agent.
 */
final class Assistant
{
    public function __construct(
        public readonly AssistantType $type,
        public readonly string $id,
    ) {
        if ('' === $id) {
            throw new \InvalidArgumentException('The assistant id cannot be empty.');
        }
    }

    public static function chat(string $id): self
    {
        return new self(AssistantType::Chat, $id);
    }

    public static function agent(string $id): self
    {
        return new self(AssistantType::Agent, $id);
    }
}
