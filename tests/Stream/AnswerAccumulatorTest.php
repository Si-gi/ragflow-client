<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Tests\Stream;

use PHPUnit\Framework\TestCase;
use SiGi\Ragflow\Model\StreamEvent;
use SiGi\Ragflow\Stream\AccumulationMode;
use SiGi\Ragflow\Stream\AnswerAccumulator;

final class AnswerAccumulatorTest extends TestCase
{
    public function testAutoDetectsIncremental(): void
    {
        $acc = new AnswerAccumulator();
        self::assertSame('Hel', $acc->push('Hel')?->content);
        self::assertSame('lo', $acc->push('lo')?->content);
        self::assertSame('Hello', $acc->getAnswer());
    }

    public function testAutoDetectsCumulativeAndEmitsReplaceOnRewrite(): void
    {
        $acc = new AnswerAccumulator();
        $acc->push('Hello');
        self::assertSame(' world', $acc->push('Hello world')?->content);

        $rewrite = $acc->push('Hi world');
        self::assertSame(StreamEvent::REPLACE, $rewrite?->type);
        self::assertSame('Hi world', $rewrite->content);
    }

    public function testCumulativeStreamHidesUnterminatedThinking(): void
    {
        $acc = new AnswerAccumulator(AccumulationMode::Cumulative);
        self::assertNull($acc->push('<think>hmm'));
        self::assertNull($acc->push('<think>hmm...</think>'));
        self::assertSame('Answer', $acc->push('<think>hmm...</think> Answer')?->content);
    }

    public function testReasoningCanBeKept(): void
    {
        $acc = new AnswerAccumulator(AccumulationMode::Incremental, hideReasoning: false);
        $acc->push('<think>x</think>A');
        self::assertSame('<think>x</think>A', $acc->getAnswer());
    }
}
