<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Stream;

use SiGi\Ragflow\Model\StreamEvent;

/**
 * Turns streamed pieces of text into delta/replace events, whatever the
 * accumulation mode used by the server.
 */
final class AnswerAccumulator
{
    private string $raw = '';
    private string $emitted = '';
    private int $pieces = 0;

    public function __construct(
        private AccumulationMode $mode = AccumulationMode::Auto,
        private readonly bool $hideReasoning = true,
    ) {
    }

    public function push(string $piece): ?StreamEvent
    {
        if ('' === $piece) {
            return null;
        }

        ++$this->pieces;
        if (AccumulationMode::Auto === $this->mode && $this->pieces >= 2) {
            $this->mode = str_starts_with($piece, $this->raw) ? AccumulationMode::Cumulative : AccumulationMode::Incremental;
        }

        $this->raw = AccumulationMode::Cumulative === $this->mode ? $piece : $this->raw.$piece;

        return $this->emit();
    }

    /** Reasoning markers sent by RAGFlow 1.0 (start_to_think / end_to_think). */
    public function startThinking(): void
    {
        $this->forceIncremental();
        $this->raw .= '<think>';
    }

    public function endThinking(): void
    {
        $this->forceIncremental();
        $this->raw .= '</think>';
    }

    public function getAnswer(): string
    {
        return $this->visible();
    }

    private function forceIncremental(): void
    {
        if (AccumulationMode::Auto === $this->mode) {
            $this->mode = AccumulationMode::Incremental;
        }
    }

    private function emit(): ?StreamEvent
    {
        $visible = $this->visible();
        if ($visible === $this->emitted) {
            return null;
        }

        $previous = $this->emitted;
        $this->emitted = $visible;

        return str_starts_with($visible, $previous)
            ? new StreamEvent(StreamEvent::DELTA, substr($visible, \strlen($previous)))
            : new StreamEvent(StreamEvent::REPLACE, $visible);
    }

    private function visible(): string
    {
        return $this->hideReasoning ? Reasoning::strip($this->raw) : $this->raw;
    }
}
