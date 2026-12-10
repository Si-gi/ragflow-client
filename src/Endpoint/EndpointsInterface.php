<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

use SiGi\Ragflow\Model\Assistant;

/**
 * Knows the routes of one RAGFlow API version.
 * Supporting a new version = adding an implementation (open/closed principle).
 */
interface EndpointsInterface
{
    public function completion(Assistant $assistant, string $question, ?string $sessionId): CompletionRequest;

    /** Path used to create, list and delete the sessions of an assistant. */
    public function sessions(Assistant $assistant): string;

    public function chats(): string;

    public function agents(): string;
}
