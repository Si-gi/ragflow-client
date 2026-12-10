<?php

declare(strict_types=1);

namespace SiGi\Ragflow;

use SiGi\Ragflow\Endpoint\EndpointsInterface;
use SiGi\Ragflow\Exception\RagflowException;
use SiGi\Ragflow\Http\ApiTransport;
use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\AssistantType;
use SiGi\Ragflow\Model\ChatAnswer;
use SiGi\Ragflow\Model\Message;
use SiGi\Ragflow\Model\StreamEvent;
use SiGi\Ragflow\Stream\AnswerAccumulator;
use SiGi\Ragflow\Stream\CompletionEventNormalizer;
use SiGi\Ragflow\Stream\Reasoning;

final class ConversationClient implements ConversationClientInterface
{
    public function __construct(
        private readonly ApiTransport $transport,
        private readonly EndpointsInterface $endpoints,
        private readonly bool $hideReasoning = true,
        private readonly CompletionEventNormalizer $normalizer = new CompletionEventNormalizer(),
    ) {
    }

    public function createSession(Assistant $assistant, ?string $name = null, ?string $userId = null): string
    {
        $body = AssistantType::Chat === $assistant->type ? ['name' => $name ?? 'Session '.date('Y-m-d H:i:s')] : [];
        if (null !== $userId) {
            $body['user_id'] = $userId;
        }

        $data = $this->transport->request('POST', $this->endpoints->sessions($assistant), ['json' => $body ?: new \stdClass()]);
        if (!\is_array($data) || !isset($data['id']) || !\is_scalar($data['id'])) {
            throw new RagflowException('RAGFlow did not return a session id.');
        }

        return (string) $data['id'];
    }

    public function stream(Assistant $assistant, string $question, ?string $sessionId = null): \Generator
    {
        $request = $this->endpoints->completion($assistant, $question, $sessionId);

        yield from $this->normalizer->normalize(
            $this->transport->stream($request->path, $request->body),
            new AnswerAccumulator($request->mode, $this->hideReasoning),
            $sessionId,
        );
    }

    public function ask(Assistant $assistant, string $question, ?string $sessionId = null): ChatAnswer
    {
        foreach ($this->stream($assistant, $question, $sessionId) as $event) {
            if (StreamEvent::DONE === $event->type) {
                return new ChatAnswer($event->content, $event->sessionId, $event->references);
            }
        }

        throw new RagflowException('RAGFlow stream ended without an answer.');
    }

    public function getHistory(Assistant $assistant, string $sessionId): array
    {
        $data = $this->transport->request('GET', $this->endpoints->sessions($assistant), ['query' => ['id' => $sessionId]]);
        $sessions = \is_array($data) && isset($data['sessions']) ? $data['sessions'] : $data;
        $session = \is_array($sessions) ? ($sessions[0] ?? null) : null;
        if (!\is_array($session)) {
            return [];
        }

        $raw = $session['messages'] ?? $session['message'] ?? [];
        $history = [];
        foreach (\is_array($raw) ? $raw : [] as $message) {
            $role = \is_array($message) ? ($message['role'] ?? null) : null;
            if (!\in_array($role, [Message::ROLE_USER, Message::ROLE_ASSISTANT], true) || !\is_scalar($message['content'] ?? null)) {
                continue;
            }
            $content = (string) $message['content'];
            $history[] = new Message($role, $this->hideReasoning ? Reasoning::strip($content) : $content);
        }

        return $history;
    }

    public function deleteSessions(Assistant $assistant, array $sessionIds): void
    {
        if ([] !== $sessionIds) {
            $this->transport->request('DELETE', $this->endpoints->sessions($assistant), ['json' => ['ids' => $sessionIds]]);
        }
    }
}
