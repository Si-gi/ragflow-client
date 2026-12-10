<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\AssistantType;
use SiGi\Ragflow\Stream\AccumulationMode;

/**
 * RAGFlow >= 1.0: the assistant id moved from the path to the body.
 */
final class V1Endpoints extends AbstractEndpoints
{
    public function completion(Assistant $assistant, string $question, ?string $sessionId): CompletionRequest
    {
        $body = $this->questionBody($question, $sessionId);

        if (AssistantType::Agent === $assistant->type) {
            return new CompletionRequest('api/v1/agents/chat/completions', ['agent_id' => $assistant->id] + $body, AccumulationMode::Auto);
        }

        return new CompletionRequest('api/v1/chat/completions', ['chat_id' => $assistant->id] + $body, AccumulationMode::Incremental);
    }
}
