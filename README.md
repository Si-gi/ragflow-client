# si-gi/ragflow-client

PHP client for the [RAGFlow](https://ragflow.io) HTTP API. It does not depend on any framework and covers chat assistants, agents, streaming and sessions.

- Normalized streaming answers: the format is the same for chats and agents, on RAGFlow 1.0 and 0.x.
- `<think>` blocks from reasoning models are hidden.
- Cited sources are grouped by document.
- Single dependency: `symfony/http-client-contracts`.

> For Symfony, use [`si-gi/ragflow-bundle`](https://github.com/si-gi/ragflow-bundle) instead: it configures this client and provides a chat widget.

## Installation

```bash
composer require si-gi/ragflow-client symfony/http-client
```

## Usage

```php
use SiGi\Ragflow\Endpoint\ApiVersion;
use SiGi\Ragflow\Model\Assistant;
use SiGi\Ragflow\Model\StreamEvent;
use SiGi\Ragflow\Ragflow;

$ragflow = Ragflow::create('https://ragflow.example.com', 'ragflow-xxxx', ApiVersion::V1); // or ApiVersion::Legacy (0.x)

$assistant = Assistant::chat('chat-id');   // or Assistant::agent('agent-id')
$conversations = $ragflow->conversations();

// Full answer
$sessionId = $conversations->createSession($assistant, 'My conversation');
$answer = $conversations->ask($assistant, 'What are the opening hours?', $sessionId);
echo $answer->answer;
foreach ($answer->references as $ref) {
    echo $ref->documentName, ' — ', $ref->snippet, PHP_EOL;
}

// Streaming
foreach ($conversations->stream($assistant, 'And on weekends?', $sessionId) as $event) {
    match ($event->type) {
        StreamEvent::DELTA => print $event->content,  // text to append
        StreamEvent::REPLACE => null,                 // the whole answer was rewritten
        StreamEvent::DONE => null,                    // $event->content = final answer, $event->references
    };
}

// History, deletion
$conversations->getHistory($assistant, $sessionId);           // list<Message>
$conversations->deleteSessions($assistant, [$sessionId]);

// Discovery
$ragflow->catalog()->listChats();
$ragflow->catalog()->listAgents();

// Any other endpoint (retrieval, datasets…): returns the "data" field
$ragflow->transport()->request('POST', 'api/v1/retrieval', ['json' => ['question' => '…', 'dataset_ids' => ['…']]]);
```

Errors (transport, non-2xx HTTP status, RAGFlow `code` ≠ 0) throw a `SiGi\Ragflow\Exception\RagflowException`, with `getHttpStatus()` and `getRagflowCode()`.

## Architecture

```
Ragflow (entry point for plain PHP)
 ├─ ConversationClient  implements ConversationClientInterface   sessions, ask, stream, history
 ├─ CatalogClient       implements CatalogClientInterface        list of chats and agents
 └─ ApiTransport                                                 HTTP, authentication, errors, SSE
      Endpoint/   EndpointsInterface ← V1Endpoints, LegacyEndpoints (routes of each API version)
      Stream/     EventStreamParser (SSE) → CompletionEventNormalizer → AnswerAccumulator → StreamEvent
      Reference/  ReferenceNormalizer (sources)
```

Each class has a single responsibility, and the clients depend on interfaces. To support a new RAGFlow API version, add an implementation of `EndpointsInterface`; the clients do not change.

## Contributing

Contributions are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md). To report a vulnerability, see [SECURITY.md](SECURITY.md).

```bash
composer install
composer qa   # coding style + Rector + PHPStan + tests
```

## License

MIT — see [LICENSE](LICENSE).
