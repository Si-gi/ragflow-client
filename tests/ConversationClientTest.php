<?php

declare(strict_types=1);

namespace SiGi\Ragflow\Tests;

use PHPUnit\Framework\TestCase;
use SiGi\Ragflow\Endpoint\ApiVersion;
use SiGi\Ragflow\Exception\RagflowException;
use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\Message;
use SiGi\Ragflow\Model\StreamEvent;
use SiGi\Ragflow\Ragflow;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ConversationClientTest extends TestCase
{
    /** @var list<array{method: string, url: string, body: mixed, headers: mixed}> */
    private array $calls = [];

    /**
     * @param list<MockResponse> $responses
     */
    private function ragflow(array $responses, ApiVersion $version = ApiVersion::V1): Ragflow
    {
        $this->calls = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$responses): MockResponse {
            $this->calls[] = ['method' => $method, 'url' => $url, 'body' => $options['body'] ?? null, 'headers' => $options['headers'] ?? []];

            return array_shift($responses) ?? new MockResponse('{"code":100,"message":"no more responses"}');
        });

        return Ragflow::create('https://rag.example.com/', 'secret-key', $version, $http);
    }

    /**
     * @param list<array<mixed>|string> $events
     */
    private function sse(array $events): MockResponse
    {
        return new MockResponse(array_map(static fn (array|string $e): string => 'data:'.(\is_string($e) ? $e : json_encode($e))."\n\n", $events));
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private function chat(string $answer, array $extra = []): array
    {
        return ['code' => 0, 'message' => 'success', 'data' => array_replace(['answer' => $answer, 'reference' => [], 'session_id' => 'sess-1'], $extra)];
    }

    public function testV1ChatStreamIsIncrementalAndHidesReasoning(): void
    {
        $ragflow = $this->ragflow([$this->sse([
            $this->chat('', ['start_to_think' => true]),
            $this->chat('let me think'),
            $this->chat('', ['end_to_think' => true]),
            $this->chat('Bonjour'),
            $this->chat(' le monde', ['reference' => ['chunks' => [
                ['content' => 'Texte', 'document_id' => 'd1', 'document_name' => 'guide.pdf', 'similarity' => 0.8],
                ['content' => 'Autre', 'document_id' => 'd1', 'document_name' => 'guide.pdf', 'similarity' => 0.5],
            ]]]),
            ['code' => 0, 'message' => 'success', 'data' => true],
        ])]);

        $events = iterator_to_array($ragflow->conversations()->stream(Assistant::chat('chat-42'), 'Salut ?', 'sess-1'), false);

        self::assertSame(['Bonjour', ' le monde'], array_map(static fn (StreamEvent $e): string => $e->content, \array_slice($events, 0, -1)));
        $done = end($events);
        self::assertInstanceOf(StreamEvent::class, $done);
        self::assertSame(StreamEvent::DONE, $done->type);
        self::assertSame('Bonjour le monde', $done->content);
        self::assertSame('guide.pdf', $done->references[0]->documentName);
        self::assertSame(2, $done->references[0]->chunks);

        self::assertSame('https://rag.example.com/api/v1/chat/completions', $this->calls[0]['url']);
        self::assertSame(['chat_id' => 'chat-42', 'question' => 'Salut ?', 'stream' => true, 'session_id' => 'sess-1'], json_decode((string) $this->calls[0]['body'], true));
        self::assertContains('Authorization: Bearer secret-key', $this->calls[0]['headers']);
    }

    public function testLegacyChatCumulativeStream(): void
    {
        $ragflow = $this->ragflow([$this->sse([$this->chat('Bon'), $this->chat('Bonjour'), $this->chat('Bonjour à tous'), ['code' => 0, 'data' => true]])], ApiVersion::Legacy);

        $answer = $ragflow->conversations()->ask(Assistant::chat('abc'), 'q', 'sess-1');

        self::assertSame('Bonjour à tous', $answer->answer);
        self::assertSame('https://rag.example.com/api/v1/chats/abc/completions', $this->calls[0]['url']);
    }

    public function testAgentEventStream(): void
    {
        $ragflow = $this->ragflow([$this->sse([
            ['event' => 'message', 'session_id' => 'agent-sess', 'data' => ['content' => 'Salut']],
            ['event' => 'message', 'session_id' => 'agent-sess', 'data' => ['content' => ' toi']],
            ['event' => 'node_finished', 'data' => ['outputs' => []]],
            ['event' => 'message_end', 'data' => ['reference' => ['chunks' => ['20' => ['document_name' => 'faq.md', 'document_id' => 'd9']]]]],
            '[DONE]',
        ])]);

        $answer = $ragflow->conversations()->ask(Assistant::agent('ag-1'), 'q');

        self::assertSame('Salut toi', $answer->answer);
        self::assertSame('agent-sess', $answer->sessionId);
        self::assertSame('faq.md', $answer->references[0]->documentName);
        self::assertSame('https://rag.example.com/api/v1/agents/chat/completions', $this->calls[0]['url']);
    }

    public function testBusinessErrorInStream(): void
    {
        $ragflow = $this->ragflow([$this->sse([['code' => 102, 'message' => 'Please input your question.']])]);

        $this->expectException(RagflowException::class);
        $this->expectExceptionMessage('Please input your question.');
        $ragflow->conversations()->ask(Assistant::chat('abc'), 'q');
    }

    public function testHttpErrorIsWrapped(): void
    {
        $ragflow = $this->ragflow([new MockResponse('{"code":109,"message":"API key is invalid!"}', ['http_code' => 401])]);

        try {
            $ragflow->conversations()->createSession(Assistant::chat('abc'));
            self::fail('Exception expected');
        } catch (RagflowException $e) {
            self::assertSame(401, $e->getHttpStatus());
            self::assertSame(109, $e->getRagflowCode());
            self::assertStringContainsString('API key is invalid', $e->getMessage());
        }
    }

    public function testSessionsAndHistory(): void
    {
        $ragflow = $this->ragflow([
            new MockResponse('{"code":0,"data":{"id":"s-1"}}'),
            new MockResponse('{"code":0,"data":{"id":"s-2"}}'),
            new MockResponse('{"code":0,"data":[{"id":"s-1","messages":[{"role":"assistant","content":"Hi"},{"role":"user","content":"Q"},{"role":"assistant","content":"<think>x</think>A"}]}]}'),
            new MockResponse('{"code":0}'),
        ]);
        $conversations = $ragflow->conversations();

        self::assertSame('s-1', $conversations->createSession(Assistant::chat('abc'), 'Test'));
        self::assertSame('https://rag.example.com/api/v1/chats/abc/sessions', $this->calls[0]['url']);
        self::assertSame('s-2', $conversations->createSession(Assistant::agent('ag'), userId: 'u1'));
        self::assertSame(['user_id' => 'u1'], json_decode((string) $this->calls[1]['body'], true));

        self::assertEquals(
            [new Message('assistant', 'Hi'), new Message('user', 'Q'), new Message('assistant', 'A')],
            $conversations->getHistory(Assistant::chat('abc'), 's-1'),
        );
        self::assertSame('https://rag.example.com/api/v1/chats/abc/sessions?id=s-1', $this->calls[2]['url']);

        $conversations->deleteSessions(Assistant::chat('abc'), ['s-1']);
        self::assertSame('DELETE', $this->calls[3]['method']);
    }

    public function testCatalogHandlesBothListShapes(): void
    {
        $ragflow = $this->ragflow([
            new MockResponse('{"code":0,"data":{"chats":[{"id":"abc","name":"Support"}],"total":1}}'),
            new MockResponse('{"code":0,"data":[{"id":"abc","name":"Support"}]}'),
            new MockResponse('{"code":0,"data":{"canvas":[{"id":"ag","title":"RH"}],"total":1}}'),
        ]);

        self::assertSame('Support', $ragflow->catalog()->listChats()[0]['name']);
        self::assertSame('Support', $ragflow->catalog()->listChats()[0]['name']);
        self::assertSame('RH', $ragflow->catalog()->listAgents()[0]['title']);
    }
}
