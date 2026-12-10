<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Stream;

use SiGi\Ragflow\Exception\RagflowException;
use SiGi\Ragflow\Http\ApiTransport;
use SiGi\Ragflow\Model\Reference;
use SiGi\Ragflow\Model\StreamEvent;
use SiGi\Ragflow\Reference\ReferenceNormalizer;

/**
 * Converts the raw payloads of any RAGFlow completion stream
 * (chat 0.x/1.0, agent events, OpenAI-like chunks) into StreamEvent objects.
 */
final class CompletionEventNormalizer
{
    public function __construct(private readonly ReferenceNormalizer $references = new ReferenceNormalizer())
    {
    }

    /**
     * @param iterable<array<mixed>> $payloads
     *
     * @return \Generator<int, StreamEvent>
     *
     * @throws RagflowException
     */
    public function normalize(iterable $payloads, AnswerAccumulator $accumulator, ?string $sessionId = null): \Generator
    {
        /** @var list<Reference> $references */
        $references = [];

        foreach ($payloads as $payload) {
            if (isset($payload['session_id']) && \is_string($payload['session_id']) && '' !== $payload['session_id']) {
                $sessionId = $payload['session_id'];
            }

            // Agent format: {"event": "message", "data": {"content": "..."}}
            if (isset($payload['event'])) {
                $data = \is_array($payload['data'] ?? null) ? $payload['data'] : [];
                switch ($payload['event']) {
                    case 'message':
                        if (($event = $accumulator->push($this->string($data['content'] ?? ''))) instanceof StreamEvent) {
                            yield $event;
                        }
                        break;
                    case 'message_end':
                        $references = $this->references->normalize($data['reference'] ?? null) ?: $references;
                        break;
                    case 'error':
                        throw new RagflowException($this->string($data['message'] ?? $payload['message'] ?? 'RAGFlow agent error.'));
                }
                continue;
            }

            // Chat format: {"code": 0, "data": {"answer": "...", "reference": {...}}} — ends with "data": true
            ApiTransport::assertBusinessSuccess($payload);
            $data = $payload['data'] ?? null;
            if (true === $data) {
                break;
            }

            // OpenAI-like chunk: {"choices": [{"delta": {"content": "..."}}]}
            if (isset($payload['choices']) && \is_array($payload['choices'])) {
                $choice = \is_array($payload['choices'][0] ?? null) ? $payload['choices'][0] : [];
                if (($event = $accumulator->push($this->string($choice['delta']['content'] ?? $choice['message']['content'] ?? ''))) instanceof StreamEvent) {
                    yield $event;
                }
                continue;
            }

            if (!\is_array($data)) {
                continue;
            }
            if (isset($data['session_id']) && \is_string($data['session_id']) && '' !== $data['session_id']) {
                $sessionId = $data['session_id'];
            }
            if (!empty($data['reference'])) {
                $references = $this->references->normalize($data['reference']) ?: $references;
            }
            if (!empty($data['start_to_think'])) {
                $accumulator->startThinking();
            }
            if (($event = $accumulator->push($this->string($data['answer'] ?? ''))) instanceof StreamEvent) {
                yield $event;
            }
            if (!empty($data['end_to_think'])) {
                $accumulator->endThinking();
            }
        }

        yield new StreamEvent(StreamEvent::DONE, $accumulator->getAnswer(), $sessionId, $references);
    }

    private function string(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : '';
    }
}
