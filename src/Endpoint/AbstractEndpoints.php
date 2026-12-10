<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\AssistantType;

/**
 * Routes that did not change between RAGFlow versions.
 */
abstract class AbstractEndpoints implements EndpointsInterface
{
    public function sessions(Assistant $assistant): string
    {
        return \sprintf('api/v1/%s/%s/sessions', $this->collection($assistant), rawurlencode($assistant->id));
    }

    public function chats(): string
    {
        return 'api/v1/chats';
    }

    public function agents(): string
    {
        return 'api/v1/agents';
    }

    protected function collection(Assistant $assistant): string
    {
        return AssistantType::Agent === $assistant->type ? 'agents' : 'chats';
    }

    /**
     * @return array<string, mixed>
     */
    protected function questionBody(string $question, ?string $sessionId): array
    {
        $body = ['question' => $question, 'stream' => true];
        if (null !== $sessionId) {
            $body['session_id'] = $sessionId;
        }

        return $body;
    }
}
