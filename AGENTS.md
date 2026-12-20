# AGENTS.md — TGram PHP

Instructions for AI coding agents working in this repository. Read this file before editing code.

## What this project is

**TGram** is a lightweight, framework-agnostic Telegram Bot API SDK for PHP **8.5+** (Bot API **10.5**), published as `mk4u/tgram`. It maps every Telegram API response to a dynamic entity object, provides attribute-driven commands/callbacks, conversations, handlers, a middleware pipeline, rich-message builders, a keyboard factory, webhook secret validation and a Symfony Console CLI. `larabot` is a separate Laravel wrapper — this repo is the core SDK.

The maintainer writes in Spanish; code, comments and docs are mixed ES/EN. Match the style of the file you are editing. Keep new docs in English.

## Repository map

| Path | Role |
|------|------|
| `src/Bot.php` | Entry point. Loads config, middlewares, command/callback maps; routes each `Update`. |
| `src/Config.php`, `src/Env.php`, `src/helpers.php` | Singleton config, `.env` parser, global helpers (`base()`, `xConfig()`, `register()`, `classValidator()`, `writeContentToFile()`). |
| `src/Core/Entity.php` | Base class for **all** 400+ entities: dynamic properties + nested entity mapping + JSON serialization. |
| `src/Core/Entities/` | One class per Telegram API type (`Message`, `Update`, `User`, `InlineKeyboardMarkup`, `InputRichMessage`, …). |
| `src/Core/ApiClient.php` | HTTP transport: multipart vs form params, response → entity mapping, error/429 handling, logging. |
| `src/Core/Methods.php` | Trait with one public method per Telegram Bot API method (`sendMessage`, `getMe`, …). |
| `src/Core/Actions/` | `Commands`, `Callbacks`, `Conversations`, `Handlers`, `Middlewares` base classes; `Traits/` holds routing/reply logic. |
| `src/Attributes/` | `#[Command('/start')]` and `#[Callback('action')]` attributes. |
| `src/Core/Factories/` | `Keyboard`, `RichMessage`, `Rich\Block`, `Rich\Table`, `Rich\Button`. |
| `src/Core/Text.php` | Formatting helpers that switch between HTML and MarkdownV2 per `parse_mode`. |
| `src/Commands/` | Symfony Console CLI commands (`install`, `register`, `hook:*`, `poll`, scaffolding, dev-only `cli`). |
| `src/Exceptions/`, `src/Events.php` | `BotException`, global error/exception handlers, Monolog-based `Events::logger()`. |
| `tgram` | CLI binary (registers the commands above; `cli` is added only outside `vendor/`). |
| `bot/`, `storage/` | Example bot / generated runtime files. **Gitignored in this repo** — treat as consumer scaffold. |
| `docs/` | Feature documentation; `README.md` links every page. |
| `tests/Unit/…`, `tests/Fixtures/` | PHPUnit 11 tests mirroring `src/` layout. |

Namespaces: `Mk4U\TGram\` → `src/` (PSR-4), `Tests\` → `tests/` (autoload-dev), and consumer bot code uses `Bot\` → `bot/` (added to composer.json by `tgram install`).

## Commands you can run

```bash
composer install                       # dependencies (vendor/ is gitignored)
vendor/bin/phpunit                     # full test suite (no composer scripts defined)
vendor/bin/phpunit --filter EntityTest # single test class/file
php -l src/Path/To/File.php            # syntax check
php vendor/bin/tgram register          # rebuild storage/commands.json + callbacks.json after changing commands/callbacks
php vendor/bin/tgram poll [seconds]    # long-polling dev run (deletes webhook first)
```

Never edit `vendor/`, `.phpunit.cache/`, `storage/logs/`, `storage/cache/` or `.env`. Never print/commit real tokens — secrets belong in `.env`; real environment variables take precedence over `.env`.

## Architecture rules that must not be broken

### 1. Entities (`src/Core/Entities/`)
- Every entity extends `Mk4U\TGram\Core\Entity` and implements `protected function setEntities(): array` returning `[json_key => EntityClass::class]`; use `[EntityClass::class]` (array wrapper) for lists of entities.
- Data arrives from Telegram as an array. Mapped keys become child entities; unmapped keys are stored verbatim as dynamic properties (snake_case). Access with `$entity->message->from->first_name`.
- Missing properties return `null`; mapped classes that do not exist throw `BotException`. Keep this graceful behavior.
- `jsonSerialize()`, `toJson()`, `__toString()`, `__debugInfo()` all expose `$properties`.
- The magic `getFoo()` / camelCase getters in `Entity::__call()` are marked `#[\Deprecated]` — do not use them or add new ones.

### 2. API methods (`src/Core/Methods.php`)
- Each method has the exact shape:

  ```php
  public function sendSomething(int|string $chat_id, /* ... */): Message
  {
      $args = get_defined_vars();
      unset($args['this']);
      return $this->sender(__FUNCTION__, $args);
  }
  ```

- **Declared return types matter**: `ApiClient::scanReturnTypes()` uses reflection on public methods of `ApiClient` (which uses this trait) to map `result` JSON to an entity. Use a concrete entity class, `bool`, or `array` — never `mixed`/union types for new API methods (the internal `sender()` helper is the only `mixed` exception). This is also why new entity classes need a matching return type to be mapped automatically.
- Optional parameters are `?type $p = null`; `ApiClient::normalizeParams()` drops `null` values (Telegram rejects them) and JSON-encodes arrays/objects.
- `parse_mode` defaults to `Config::get('parse_mode', 'HTML')` when not supplied.
- `InputFile` parameters trigger `multipart/form-data` via `buildMultipart()`.

### 3. Config & bootstrap
- `Config::init()` is a **singleton** and requires `token` and `abs_path`. In tests reset it with reflection before re-init (see `tests/Unit/Core/ApiClientTest.php`).
- `secret` is stored in plain text in `storage/config.php`; `Config::secretToken()` returns `md5(secret)` and that hash is both sent to Telegram (`hook:set`) and validated against `X-Telegram-Bot-Api-Secret-Token`. Keep both sides identical.
- `xConfig()` loads `.env` only if present, then requires `storage/config.php`. `Env::load()` never overwrites real environment variables.

### 4. Update routing (`src/Bot.php` + `src/Core/Actions/Traits/`)
- `run(?Update $update = null)`: `null` → webhook (`Request::create()`, JSON body, secret-header check); non-null → polling.
- Route by `Update::type()`:
  - `message` → conversation (cache key `chat_id:user_id`) → command → `/generic` fallback.
  - `callback_query` → exact `callback_data` match, else split on `|`: `action|param` → `setParam($param)`.
  - anything else → `Bot\Handlers\<StudlyType>` validated with `classValidator(..., Handlers::class)`.
- Commands: keys in `storage/commands.json` include the leading slash (`/start`); text after the command becomes `arg(0)`, `arg(1)`… via `setArgs()`.
- Middlewares: `global` → `types[<update type>]` → `commands[<command without slash>]` from `bot/middleware.php`. A middleware must call `$next()` to continue; returning `false`/`null` (e.g. `abort()`) stops the pipeline.
- All action classes get Telegram methods through `MethodsHandler` (`reply()`, `isAdmin()`, `getActiveEntity()`, `executeCommand()`).

### 5. Registration
- `#[Command('/name')]` classes **must** extend `Core\Actions\Commands` and implement `execute(): void` + `static description(): string`.
- `#[Callback('action')]` classes **must** extend `Core\Actions\Callbacks` and implement `execute(): void`; use `$this->message()` (not `getMessage()`) and `getParam()`.
- `register()` scans `bot/` recursively, derives `Bot\...` namespace from the path, and writes the JSON maps. **Run `php vendor/bin/tgram register` after adding or renaming commands/callbacks**, otherwise they will not dispatch.

### 6. Tests
- PHPUnit 11, bootstrap `vendor/autoload.php`, suite `tests/`, coverage source `src/` (see `phpunit.xml`).
- Put tests in `tests/Unit/<mirrored src path>/<Class>Test.php`, namespace `Tests\Unit\...`, using `PHPUnit\Framework\TestCase`.
- Never make real HTTP calls: inject a fake via `Config::set('http_client', ...)` / fixtures like `tests/Fixtures/RecordingHttpClient.php`, or test protected helpers with `ReflectionMethod` (see `ApiClientTest`).
- Cover both success and failure paths (`BotException`, missing entities, invalid JSON, 429 `retryAfter`).

### 7. Docs
- Feature docs live in `docs/*.md` and must be linked from the Documentation list in `README.md`. Keep the Bot API version badge consistent (currently 10.5).

## Common workflows

**Add a Telegram API method:** add it to `src/Core/Methods.php` with the established signature/return type → add or reuse the entity in `src/Core/Entities/` → add a unit test for argument normalization/mapping → document in `docs/methods.md`.

**Add an entity:** create `src/Core/Entities/<Name>.php` extending `Entity` with `setEntities()` for nested fields → reference it from the parent entity's map and/or as a method return type → add a mapping test in `tests/Unit/Core/Entities/`.

**Add a bot command/callback:** prefer the CLI scaffold (`php vendor/bin/tgram command|callback`), or mirror `bot/Commands/Start.php` / `docs/callbacks.md` → run `register` → verify in `storage/commands.json`.

**Add a middleware:** extend `Core\Actions\Middlewares`, implement `handle(\Closure $next)`, register the class in `bot/middleware.php` under `global`, `types` or `commands`.

## Gotchas

- `storage/commands.json` keys have `/`; middleware `commands` keys do **not**.
- `update->type()` is the source of truth; unknown types throw `BotException` from `Bot::run()`.
- Non-200 or `ok:false` responses throw `BotException`; HTTP 429 sets `retryAfter` (used by `poll`).
- `ExceptionHandler` converts PHP errors to `ErrorException`, logs to `storage/logs/`, and exits — be careful when testing global handlers.
- `Events::logger()` writes to `storage/logs/<file>`; channels are cached by `"$name:$file"`.
- This repo's `.gitignore` excludes `/bot/`, `/storage/`, `/*.php` (root), `vendor/` and `.env`. Do not assume those files are tracked.
- There are **no composer scripts**; run PHPUnit directly via `vendor/bin/phpunit`.

<!-- tgram:skills:start -->
## TGram AI skills

TGram ships skills for coding agents. Read them before writing or reviewing bot code:

- `.claude/skills/tgram/SKILL.md` — SDK patterns (entities, commands, callbacks, keyboards, conversations, middleware).
- `.claude/skills/tgram-cli/SKILL.md` — CLI workflow (`install`, `register`, `hook:*`, `poll`).
- `.codex/skills/` contains the same skills for Codex and other agents that read that directory.

Refresh them with `php vendor/bin/tgram skills` (add `--force` to overwrite local edits).
<!-- tgram:skills:end -->
