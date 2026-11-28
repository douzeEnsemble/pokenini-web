# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

**Pokénini Web** — Symfony 8.0 frontend (PHP ≥ 8.5) for a Pokémon living/alternate/gender extended dex tracker. It communicates with a separate backend API (`pokenini-api`) over HTTP. No database — all data comes from that API.

## Commands

All commands run inside the Docker PHP container via `make`. The host has no PHP toolchain.

```bash
make start          # build images, install vendors, start containers, clear cache
make stop           # tear down containers
make bash           # open a shell in the PHP container
make composer c="require foo/bar"
```

### Tests

```bash
make tests          # all tests (unit + integration + browser: Chrome + Firefox in parallel)
make tests-unit     # Unit only
make tests-integration  # Integration only
make tests-browser  # Browser tests (Chrome + Firefox in parallel)
make tests-browser-chrome   # Browser tests against Chrome only
make tests-browser-firefox  # Browser tests against Firefox only
make tests-api-mocked   # only tests in group api-mocked-testing
```

To run a **single test file or method** directly inside the container:

```bash
docker compose exec php php vendor/bin/phpunit tests/src/Integration/Controller/Album/Display/CommonTest.php
docker compose exec php php vendor/bin/phpunit --filter testListEdit tests/src/Integration/Controller/Album/Display/CommonTest.php
```

Save HTML output for debugging: `file_put_contents('tests/last.html', $client->getCrawler()->html());`

### Quality (run all before pushing)

```bash
make quality        # infra-quality + code-quality
make code-quality   # editorconfig + jsonlint + phpcsfixer + phpmd + psalm + phpstan + deptrac + lint:yaml + w3c
make phpcsfixer-fix # auto-fix code style
make security       # composer audit + local-php-security-checker
```

### Measures (coverage + mutation)

```bash
make measures       # coverage (100% required) + infection (100% MSI required)
```

### Baseline updates

```bash
# Psalm
docker compose exec php php tools/psalm/vendor/bin/psalm --show-info=false --no-cache --find-unused-psalm-suppress --no-suggestions --taint-analysis --set-baseline --update-baseline
# PHPStan
docker compose exec php php tools/phpstan/vendor/bin/phpstan --generate-baseline --memory-limit=-1
# PHPMD
docker compose exec php php tools/phpmd/vendor/bin/phpmd --update-baseline --generate-baseline src,tests text phpmd.ruleset.xml
```

## Architecture

### Request flow

```
Browser → Nginx → Symfony (PHP-FPM)
                      ↓
              Controller
                ↓         ↓
            Service    AlbumFilters (query param parsing)
                ↓
          Service\Api (HTTP client to pokenini-api)
                ↓
          ResponseObject (deserialized from JSON)
```

### Source layers (`src/`)

| Layer             | Role                                                                                                                                                                                                                         |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Controller/`     | One controller per feature page. Thin: delegates to Services, renders Twig.                                                                                                                                                  |
| `Service/`        | Orchestration layer. Composes Back services, handles null/exception from HTTP.                                                                                                                                               |
| `Service/Api/`    | All HTTP calls to the backend API. Extend `AbstractApiService` which handles auth headers (Bearer token + X-Provider), cafile, and logging.                                                                                  |
| `ResponseObject/` | Plain PHP objects populated by the Symfony Serializer from API JSON. No logic.                                                                                                                                               |
| `DTO/`            | Input/output data containers between Controller and Service, not tied to API shape.                                                                                                                                          |
| `AlbumFilters/`   | `FromRequest` parses query params into an `AlbumFilterBag` value object. `AlbumFilterBag` provides `toApiParams()` (maps short keys to long API keys, normalises to `string[][]`) and `toRouteParams()` (returns the mixed array for Twig/redirectToRoute). |
| `Security/`       | OAuth2 authenticators (Discord, Google, Fake for dev). `User` holds roles and `AccessToken`. `UserTokenService` exposes `getLoggedUserId()` which is `sha1($userIdentifier)` — this is the trainer ID used in URLs as `?t=`. |
| `Twig/`           | Twig filters and functions for app-specific helpers, declared with `#[AsTwigFilter]` / `#[AsTwigFunction]` (no `AbstractExtension`), so a class is only created when a template uses it.                                                                                                                                                                                    |
| `Validator/`      | Custom Symfony constraints (e.g. `CatchStates`).                                                                                                                                                                             |

Layer dependencies are enforced by **Deptrac** (`deptrac.yaml`). Controllers must not reach into `Service\Api` directly.

### Routing

All routes are prefixed `/{_locale}` (`en` or `fr`). Routes are defined via PHP attributes on controllers (`#[Route(...)]`). The root `/` redirects to `app_home_index`.

### Authentication

- **Prod/staging**: Discord or Google OAuth2 (`knpu/oauth2-client-bundle`).
- **Dev only**: Fake authenticator. Use:
    - `http://localhost/fr/connect/f/c?t=admin` → admin session
    - `http://localhost/fr/connect/f/c?t=collector` → collector session
    - `http://localhost/fr/connect/f/c?t=trainer` → trainer session

### User roles

`ROLE_USER` → `ROLE_TRAINER` → `ROLE_COLLECTOR` → `ROLE_ADMIN`. Access control is in `config/packages/security.yaml`.

### HTTP mock server (Moco)

Integration tests run against **Moco** mock servers that replay JSON fixtures:
- `moco.back` container → fixtures in `tests/resources/moco/Back/` (pokenini-back API responses)
- `moco.matomo.gbl` container → fixtures in `tests/resources/moco/Matomo/` (Matomo analytics responses)

Tests in group `api-mocked-testing` depend on these. Never mock the HTTP client in integration tests — use Moco fixtures.

### Infrastructure

| Service            | Purpose                                                           |
| ------------------ | ----------------------------------------------------------------- |
| `php`              | PHP 8.5 FPM (dev image)                                           |
| `web`              | Nginx                                                             |
| `redis`            | Cache backend (Symfony Cache + tags)                              |
| `moco.back`        | Moco mock for `pokenini-back` API responses                       |
| `moco.matomo.gbl`  | Moco mock for Matomo analytics responses                          |
| `chrome`           | Selenium Standalone Chromium (WebDriver for Panther browser tests)|
| `firefox`          | Selenium Standalone Firefox (WebDriver for Panther browser tests) |

### Key Implementation Patterns

**App Version Caching**: Application version is cached at bootstrap to avoid repeated reads. Handled by the caching layer and exposed via configuration.

**Filesystem Operations**: Uses `Symfony\Component\Filesystem\Filesystem` for all file operations (avoid direct PHP functions like `mkdir`, `file_put_contents`).

### Tools (separate Composer installs in `tools/`)

PHPStan, Psalm, PHP CS Fixer, PHPMD, Deptrac, Infection, jsonlint, cachetool. Each has its own `vendor/` under `tools/<name>/`. Run via `make <toolname>` or directly via `docker compose exec php php tools/<name>/vendor/bin/<name>`.

**Psalm** runs twice: once for taint analysis (`--taint-analysis`), once for standard analysis (baselines configured separately).

### Test structure

```
tests/src/
    Unit/          # Pure PHPUnit mocks, no HTTP, no container
    Integration/   # WebTestCase with Moco HTTP mocks, group api-mocked-testing
    Browser/       # Browser tests using Panther + Selenium (Chrome + Firefox)
    Common/Traits/ # Shared PHPUnit helpers (WithConsecutive)
tests/Utils/     # Shared test utilities
tests/resources/
    moco/Back/     # Moco JSON fixture files for pokenini-back API
    moco/Matomo/   # Moco JSON fixture files for Matomo analytics
```

Every test class is `final`, `@internal`, uses `#[CoversClass(...)]`, and extends either `TestCase` (unit) or `WebTestCase` (integration).

## Commits and releases

- Commit messages and pull request titles follow [Conventional Commits](https://www.conventionalcommits.org): `type(scope): subject`, with `type` in `feat`, `fix`, `perf`, `revert`, `docs`, `style`, `refactor`, `test`, `build`, `ci`, `chore`. A breaking change is `type!:` or a `BREAKING CHANGE:` footer. Rules in `.commitlintrc.json`, checked by the `Conventional commits` workflow and, locally, by the hook enabled with `make hooks`.
- Pull requests are rebase-merged: every commit of the PR lands on `main` as is, so each commit message must be conventional (checked by the `commits` job).
- On every push on `main`, `release.yml` runs semantic-release: `feat` → minor, `fix` / `perf` / `build(deps)` → patch, breaking → major, anything else → no release. A release is created as a GitHub **prerelease** (staging); `make promote` in pi-projects turns it into a release (prod). It needs the `RELEASE_TOKEN` secret (fine-grained PAT, Contents: read and write on this repository).

## Documentation

- `doc/` — stable reference, read by humans and by agents: architecture, coding conventions, improvement backlog, dependency inventory.
- `docs/` — dated specs and plans, one per piece of work (`YYYY-MM-DD-topic.md`).
