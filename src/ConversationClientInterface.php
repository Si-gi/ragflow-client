<?php

declare(strict_types=1);

namespace SiGi\Ragflow;

use SiGi\Ragflow\Exception\RagflowException;
use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\ChatAnswer;
use SiGi\Ragflow\Model\Message;
use SiGi\Ragflow\Model\StreamEvent;

/**
 * Talking with a chat assistant or an agent.
 */
interface ConversationClientInterface
{
    /**
     * Creates a conversation and returns its RAGFlow session id.
     *
     * @throws RagflowException
     */
    public function createSession(Assistant $assistant, ?string $name = null, ?string $userId = null): string;

    /**
     * Asks a question; yields delta/replace events, then exactly one "done" event.
     *
     * @return \Generator<int, StreamEvent>
     *
     * @throws RagflowException
     */
    public function stream(Assistant $assistant, string $question, ?string $sessionId = null): \Generator;

    /**
     * Asks a question and waits for the full answer.
     *
     * @throws RagflowException
     */
    public function ask(Assistant $assistant, string $question, ?string $sessionId = null): ChatAnswer;

    /**
     * @return list<Message>
     *
     * @throws RagflowException
     */
    public function getHistory(Assistant $assistant, string $sessionId): array;

    /**
     * @param list<string> $sessionIds
     *
     * @throws RagflowException
     */
    public function deleteSessions(Assistant $assistant, array $sessionIds): void;
}
