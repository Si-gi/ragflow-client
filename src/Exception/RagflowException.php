<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Exception;

/**
 * Raised on transport errors, non-2xx HTTP statuses and RAGFlow business errors (code != 0).
 */
final class RagflowException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?int $ragflowCode = null,
        private readonly ?int $httpStatus = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** Business code returned by RAGFlow (102 = invalid data, 109 = authentication...). */
    public function getRagflowCode(): ?int
    {
        return $this->ragflowCode;
    }

    public function getHttpStatus(): ?int
    {
        return $this->httpStatus;
    }
}
