<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Endpoint;

use SiGi\Ragflow\Stream\AccumulationMode;

/**
 * What to send to ask a question, and how the streamed answer must be read.
 */
final class CompletionRequest
{
    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        public readonly string $path,
        public readonly array $body,
        public readonly AccumulationMode $mode = AccumulationMode::Auto,
    ) {
    }
}
