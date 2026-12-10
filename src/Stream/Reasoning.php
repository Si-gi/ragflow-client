<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Stream;

/**
 * Removes the <think>...</think> part produced by reasoning models.
 */
final class Reasoning
{
    public static function strip(string $text): string
    {
        // Closed blocks, and an unterminated one still being streamed.
        return ltrim((string) preg_replace('#<think>.*?(?:</think>|$)#s', '', $text));
    }
}
