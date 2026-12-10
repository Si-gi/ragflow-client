<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Tests\Reference;

use PHPUnit\Framework\TestCase;
use SiGi\Ragflow\Reference\ReferenceNormalizer;

final class ReferenceNormalizerTest extends TestCase
{
    public function testGroupsChunksByDocumentAndSortsBySimilarity(): void
    {
        $refs = (new ReferenceNormalizer())->normalize(['chunks' => [
            ['document_id' => 'a', 'document_keyword' => 'a.pdf', 'content' => 'low', 'similarity' => 0.2],
            ['document_id' => 'b', 'document_name' => 'b.pdf', 'content' => '<b>mid</b>', 'similarity' => 0.5, 'url' => 'https://x/b'],
            ['document_id' => 'a', 'document_keyword' => 'a.pdf', 'content' => 'high', 'similarity' => 0.9],
        ]]);

        self::assertCount(2, $refs);
        self::assertSame('a.pdf', $refs[0]->documentName);
        self::assertSame('high', $refs[0]->snippet);
        self::assertSame(2, $refs[0]->chunks);
        self::assertSame('mid', $refs[1]->snippet);
        self::assertSame('https://x/b', $refs[1]->url);
    }

    public function testInvalidShapesGiveEmptyList(): void
    {
        $normalizer = new ReferenceNormalizer();
        self::assertSame([], $normalizer->normalize(null));
        self::assertSame([], $normalizer->normalize([]));
        self::assertSame([], $normalizer->normalize(['chunks' => 'x']));
    }
}
