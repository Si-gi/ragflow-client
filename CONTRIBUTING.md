# Contributing to si-gi/ragflow-client

Thanks for your interest! This library is the framework-agnostic PHP client for the RAGFlow HTTP API. The Symfony integration lives in [si-gi/ragflow-bundle](https://github.com/si-gi/ragflow-bundle).

**Does my change belong here?** Yes if it is about the RAGFlow API: endpoints, request or response formats, streaming, error handling. Anything Symfony-specific (configuration, controllers, Twig, the widget) belongs in the bundle.

## Setup

```bash
git clone https://github.com/si-gi/ragflow-client.git
cd ragflow-client
composer install
composer qa          # coding style + Rector + PHPStan (level 8) + tests
```

Individual commands: `composer test`, `composer phpstan`, `composer cs` / `composer cs-fix` (coding style), `composer rector` / `composer rector-fix` (automated refactorings, see `rector.php`).

## Design rules

- Keep the library framework-agnostic: the only runtime dependency is `symfony/http-client-contracts`.
- One responsibility per class (see the *Architecture* section of the README).
- Depend on interfaces: `ConversationClientInterface`, `CatalogClientInterface`, `EndpointsInterface`.
- **New RAGFlow API version:** add an implementation of `EndpointsInterface` and a case to the `ApiVersion` enum. The clients must not change.
- **New response format:** handle it in `CompletionEventNormalizer` or `ReferenceNormalizer`, with a test built from a real RAGFlow payload.

## Pull requests

- One pull request = one topic, with tests.
- Update `CHANGELOG.md` (*Unreleased* section).
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/): `feat: …`, `fix: …`, `docs: …`.
- Breaking changes to the public API (interfaces, models, `Ragflow::create()`) must be called out in the pull request and in the changelog.
