<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Stream;

/**
 * Incremental Server-Sent Events decoder: bytes in, JSON payloads of "data:" lines out.
 * Stops at "data: [DONE]".
 */
final class EventStreamParser
{
    private string $buffer = '';
    private bool $done = false;

    /**
     * @return list<array<mixed>>
     */
    public function feed(string $chunk): array
    {
        $this->buffer .= $chunk;
        $payloads = [];

        while (!$this->done && false !== $pos = strpos($this->buffer, "\n")) {
            $line = substr($this->buffer, 0, $pos);
            $this->buffer = substr($this->buffer, $pos + 1);

            if (null !== $payload = $this->parseLine($line)) {
                $payloads[] = $payload;
            }
        }

        return $payloads;
    }

    /**
     * Parses what is left in the buffer, including a plain JSON (non-SSE) body.
     *
     * @return list<array<mixed>>
     */
    public function flush(): array
    {
        $rest = trim($this->buffer);
        $this->buffer = '';
        if ($this->done || '' === $rest) {
            return [];
        }

        $payload = $this->parseLine(str_starts_with($rest, 'data:') ? $rest : 'data:'.$rest);

        return null === $payload ? [] : [$payload];
    }

    public function isDone(): bool
    {
        return $this->done;
    }

    /**
     * @return array<mixed>|null
     */
    private function parseLine(string $line): ?array
    {
        $line = trim($line);
        if (!str_starts_with($line, 'data:')) {
            return null; // blank separator, "event:", "id:", comments...
        }

        $data = trim(substr($line, 5));
        if ('[DONE]' === $data) {
            $this->done = true;

            return null;
        }

        try {
            $payload = json_decode($data, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return \is_array($payload) ? $payload : null;
    }
}
