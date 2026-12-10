<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Stream\AccumulationMode;

/**
 * RAGFlow 0.x: /api/v1/{chats|agents}/{id}/completions.
 */
final class LegacyEndpoints extends AbstractEndpoints
{
    public function completion(Assistant $assistant, string $question, ?string $sessionId): CompletionRequest
    {
        return new CompletionRequest(
            \sprintf('api/v1/%s/%s/completions', $this->collection($assistant), rawurlencode($assistant->id)),
            $this->questionBody($question, $sessionId),
            AccumulationMode::Auto,
        );
    }
}
