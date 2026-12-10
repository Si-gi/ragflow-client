<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Tests\Stream;

use PHPUnit\Framework\TestCase;
use SiGi\Ragflow\Stream\EventStreamParser;

final class EventStreamParserTest extends TestCase
{
    public function testHandlesLinesSplitAcrossChunks(): void
    {
        $parser = new EventStreamParser();

        self::assertSame([], $parser->feed('data: {"a":'));
        self::assertSame([['a' => 1], ['b' => 2]], $parser->feed("1}\r\n\r\nevent: x\ndata:{\"b\":2}\n"));
        self::assertSame([], $parser->feed("data: [DONE]\n\ndata: {\"c\":3}\n"));
        self::assertTrue($parser->isDone());
        self::assertSame([], $parser->flush());
    }

    public function testFlushParsesPlainJsonBody(): void
    {
        $parser = new EventStreamParser();
        $parser->feed('{"code":0,"data":{"answer":"x"}}');

        self::assertSame([['code' => 0, 'data' => ['answer' => 'x']]], $parser->flush());
    }

    public function testIgnoresInvalidJson(): void
    {
        self::assertSame([], (new EventStreamParser())->feed("data: not json\n"));
    }
}
