<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Reference;

use SiGi\Ragflow\Model\Reference;

/**
 * RAGFlow returns references with different shapes depending on the endpoint/version
 * (chunks as list or map, document_name vs document_keyword...). This turns them
 * into a list of unique source documents, best match first.
 */
final class ReferenceNormalizer
{
    /**
     * @return list<Reference>
     */
    public function normalize(mixed $reference): array
    {
        $chunks = \is_array($reference) ? ($reference['chunks'] ?? null) : null;
        if (!\is_array($chunks)) {
            return [];
        }

        /** @var array<string, Reference> $documents */
        $documents = [];
        foreach ($chunks as $chunk) {
            if (!\is_array($chunk)) {
                continue;
            }

            $docId = $this->firstString($chunk, ['document_id', 'doc_id']);
            $name = $this->firstString($chunk, ['document_name', 'document_keyword', 'docnm_kwd', 'doc_name']) ?? 'Document';
            $content = $this->firstString($chunk, ['content', 'content_with_weight']) ?? '';
            $similarity = is_numeric($chunk['similarity'] ?? null) ? (float) $chunk['similarity'] : null;
            $key = $docId ?? $name;
            $existing = $documents[$key] ?? null;

            if (null === $existing) {
                $documents[$key] = new Reference($docId, $name, $this->snippet($content), $similarity, $this->firstString($chunk, ['url']));
                continue;
            }

            $better = null !== $similarity && $similarity > ($existing->similarity ?? -1);
            $documents[$key] = new Reference(
                $existing->documentId,
                $existing->documentName,
                $better ? $this->snippet($content) : $existing->snippet,
                $better ? $similarity : $existing->similarity,
                $existing->url,
                $existing->chunks + 1,
            );
        }

        $documents = array_values($documents);
        usort($documents, static fn (Reference $a, Reference $b): int => ($b->similarity ?? 0) <=> ($a->similarity ?? 0));

        return $documents;
    }

    /**
     * @param array<mixed> $chunk
     * @param list<string> $keys
     */
    private function firstString(array $chunk, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($chunk[$key]) && \is_scalar($chunk[$key]) && '' !== (string) $chunk[$key]) {
                return (string) $chunk[$key];
            }
        }

        return null;
    }

    private function snippet(string $content): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($content)));

        return mb_strlen($text) > 280 ? mb_substr($text, 0, 277).'…' : $text;
    }
}
