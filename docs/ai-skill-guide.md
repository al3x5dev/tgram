# TGram AI End-to-End Guide

**TGram** is a lightweight Telegram Bot API SDK for PHP 8.5+. This guide covers everything needed to build, maintain, and debug bots, designed so IA agents (Claude, Codex, etc.) can use it effectively.

---

## 1. Installation and Configuration

```bash
composer require mk4u/tgram
php vendor/bin/tgram install
```

### Interactive `install` flow

1. **Bot Token** — From @BotFather (required).
2. **Webhook Secret Token** — Optional but recommended. Uses `md5(secret)` in the `X-Telegram-Bot-Api-Secret-Token` header.
3. **Administrator IDs** — Comma-separated list of Telegram user IDs.
4. **Debug Mode** — `true/false`. activates development logs.

### Generated Files

- `.env` — `BOT_TOKEN`, `BOT_SECRET`, `BOT_MANAGERS`, `BOT_DEBUG`.
- `storage/config.php` — Internal configuration (never edit directly, use `.env`).
- `bot/Commands/Start.php`, `Help.php`, `Generic.php` — Example commands.
- `bot/middleware.php` — Empty default middleware pipeline.

### Update Reception Modes

| Mode | Command | When to Use |
|------|---------|-------------|
| **Webhook** | `php vendor/bin/tgram hook:set https://your-domain.com/index.php` | Production, requires public HTTPS URL. |
| **Polling** | `php vendor/bin/tgram poll [seconds]` | Development/local, no public URL needed. |

#### Webhook — Security

- The secret is configured in `.env` as `BOT_SECRET`.
- TGram calculates `md5(secret)` and sends it in the `X-Telegram-Bot-Api-Secret-Token` header.
- The header is validated automatically in `Bot::run()`.
- **If you change the secret**, re-run `hook:set`.

#### Polling — Resilience

- On startup, automatically calls `hook:delete` to avoid 409 conflict.
- If Telegram responds 429, reads `retry_after` and waits that many seconds.
- Ctrl+C to stop it; in production use a process supervisor (systemd, supervisord).

---

## 2. Commands — End-to-End

### Structure

```
bot/Commands/
├── Start.php
├── Help.php
├── Generic.php
└── (your custom commands)
```

### Required Pattern

```php
namespace Bot\Commands;

use Mk4U\TGram\Attributes\Command;
use Mk4U\TGram\Core\Actions\Commands;

#[Command('/start')]
final class Start extends Commands
{
    public function execute(): void
    {
        $this->reply('Welcome!');
    }

    public static function description(): string
    {
        return 'Start command';
    }
}
```

### Requirements

- Extend `Core\Actions\Commands`.
- Implement `execute(): void`.
- Implement `static description(): string`.
- Use the `#[Command]` attribute.

### Arguments

```php
// In the /start hello world command
// $this->arg(0) → "hello"
// $this->arg(1) → "world"
// $this->args()   → ["hello", "world"]
```

### Registration

```bash
php vendor/bin/tgram register
```

Must be run after creating or renaming any command. Keys in `storage/commands.json` include the `/`.

### Full Flow in the Bot

1. Telegram sends update with message `/start hello world`.
2. `Bot::run()` detects `type = message` and `isCommand()`.
3. Extracts command name: `start`.
4. Looks up the associated class in `storage/commands.json`.
5. Executes `$class->execute()` with `$this->args()` loaded.

---

## 3. Callbacks — Inline Buttons

### Structure

```
bot/Callbacks/
├── JoinGame.php
└── (your custom callbacks)
```

### Required Pattern

```php
namespace Bot\Callbacks;

use Mk4U\TGram\Attributes\Callback;
use Mk4U\TGram\Core\Actions\Callbacks;

#[Callback('join_game')]
final class JoinGame extends Callbacks
{
    public function execute(): void
    {
        $gameId = $this->getParam();   // from "join_game|42"
        $this->reply("Joined game #$gameId");
    }
}
```

### `#[Callback('action')]` Attribute

- The string is the `callback_data` sent when the user clicks.
- **Dynamic Routing**: if there's no exact match, it splits by `|` and the first segment is the key; the rest (`parts[1]`) is passed to `setParam()`.

### Example with Parameter

```php
// When creating the button:
$button = InlineButton::make('Join')
    ->callback('join_game|42');

// In the handler:
#[Callback('join_game')]
final class JoinGame extends Callbacks
{
    public function execute(): void
    {
        $id = $this->getParam(); // "42"
        $this->reply("Joined #$id");
    }
}
```

### Useful Methods

- `$this->message()` — Returns `Message|InaccessibleMessage` (auto-resolves).
- `$this->getParam()` — Returns `?string` from the parameter after `|`.
- `$this->reply($text)` — Responds to the current chat.

---

## 4. Keyboards — Inline and Reply

### Inline Keyboard

```php
use Mk4U\TGram\Core\Factories\Keyboard;
use Mk4U\TGram\Core\Factories\Keyboard\InlineButton;

$markup = Keyboard::inline()
    ->row(
        InlineButton::make('A')->callback('action_a'),
        InlineButton::make('B')->callback('action_b')
    )
    ->row(
        InlineButton::make('C')->callback('action_c')
    )
    ->build();

// In the reply:
$this->reply('Choose an option:', ['reply_markup' => $markup]);
```

### Inline Keyboard Methods

- `->row($buttons, $buttons2, ...)` — Adds a row of buttons.
- `->nullable()` — Makes the keyboard nullable.
- `->one_time_keyboard()` — Hides after use.
- `->resize_keyboard()` — Resizes in private chats.
- `->persistent()` — Persistent in groups.

### Reply Keyboard (Classic)

```php
use Mk4U\TGram\Core\Factories\Keyboard;

$markup = Keyboard::reply()
    ->row(
        Keyboard\ReplyButton::make('Option 1'),
        Keyboard\ReplyButton::make('Option 2')
    )
    ->persistent()
    ->resize()
    ->placeholder('Choose an option')
    ->selective()
    ->build();

$this->reply('Choose an option:', ['reply_markup' => $markup]);
```

Methods: `->one_time()`, `->selective()`, `->switch_to_current_menu()`.

### Remove Keyboard

```php
use Mk4U\TGram\Core\Factories\Keyboard;

$remove = Keyboard::remove(/* $selective = false */);
$this->reply('Message without keyboard', ['reply_markup' => $remove]);
```

---

## 5. Conversations — Multi-step Flows

### Multi-step Flow Example

```php
namespace Bot\Conversations;

use Mk4U\TGram\Core\Actions\Conversations;

final class Registration extends Conversations
{
    public function start(): void
    {
        $this->ask('What is your name?', 'name');
    }

    public function name(): void
    {
        $name = $this->update->message->text;
        $this->reply("Hello $name, how old are you?");
        $this->setStep('age');
    }

    public function age(): void
    {
        $age = $this->update->message->text;
        $this->reply("Thank you, you are $age years old. Registration complete.");
        $this->stopConversation();
    }
}
```

### Key Methods

- `$this->ask($message, $step)` — Responds and sets the current step.
- `$this->reply($message)` — Sends a simple message.
- `$this->setStep($step)` — Saves the step in cache (PSR-16).
- `$this->getData($key)` — Gets data from current cache.
- `$this->stopConversation()` — Clears cache and ends the flow.

### Cache

- Key: `hash('sha256', "{$chatId}:{$userId}")` — avoids non-PSR-16 characters (`:` and negatives).
- Default TTL: 600 seconds (10 min).
- `mk4u/cache` v1 validates keys: only `[A-Za-z0-9_.]` are allowed.

---

## 6. Middleware — Filter Pipeline

### Structure

```
bot/middleware.php
```

### Example: Logging Middleware

```php
use Bot\Middlewares\UpdateLoggerMiddleware;

return [
    'global' => [
        UpdateLoggerMiddleware::class,
    ],
    'types' => [
        'message' => [],
        'command' => [],
        'callback_query' => [],
    ],
    'commands' => [
        // 'start' => [LoggerMiddleware::class],
    ],
];
```

### Middleware Class

```php
namespace Bot\Middlewares;

use Mk4U\TGram\Core\Actions\Middlewares;
use Mk4U\TGram\Config;
use Mk4U\TGram\Events;

class UpdateLoggerMiddleware extends Middlewares
{
    public function handle(Closure $next): bool
    {
        if (Config::get('debug')) {
            Events::logger('development', 'update.log', json_encode($this->update));
        }
        return $next(); // continue pipeline
    }
}
```

### Execution Order

1. `global` — Always runs (applies to all types).
2. `types.[update_type]` — `message`, `command`, `callback_query`, etc.
3. `commands.[command_without_slash]` — Only for that specific command.

A middleware must call `$next()` to continue; returning `false`/`null` (or using `$this->abort('message')`) stops the pipeline.

---

## 7. Rich Messages — Pretty Messages

### Blocks

```php
use Mk4U\TGram\Core\Factories\RichMessage;
use Mk4U\TGram\Core\Factories\Rich\Block;
use Mk4U\TGram\Core\Factories\Rich\Button;
use Mk4U\TGram\Core\Factories\Rich\Table;

$msg = RichMessage::make()
    ->block(Block::title('📋 Order'))
    ->block(Block::divider())
    ->block(Block::section('Client: Juan Pérez'))
    ->block(Block::section('Product: "The Little Prince"'))
    ->block(Block::actions(
        Button::url('View on Web', 'https://example.com/order'),
        Button::postback('Confirm', 'order_confirm|yes')
    ))
    ->build();

$this->reply('Your order:', ['reply_markup' => $msg]);
```

### Buttons in Rich Messages

```php
use Mk4U\TGram\Core\Factories\Rich\Button;

$btns = [
    Button::url('Web', 'https://example.com'),
    Button::postback('Accept', 'accept_offer'),
    Button::calendar('Date', 'date_selector'),
];

$msg->block(Block::actions(...$btns));
```

### Tables

```php
$table = Table::create('Order History')
    ->addColumn('ID')
    ->addColumn('Product')
    ->addColumn('Price')
    ->addRow(['#101', 'Pen', '$1.00'])
    ->addRow(['#102', 'Notebook', '$2.50']);

$msg->block(Block::table($table));
```

---

## 8. Entities — Dynamic Telegram Response Mapping

TGram maps every API response to dynamic objects. **Never** use the magical getters `getFoo()` (they are marked `#[\\Deprecated]`).

### Basic Access

```php
$update = $bot->getLastUpdate(); // or received via webhook/polling

$chatId = $update->message->chat->id;
$fromName = $update->message->from->first_name ?? '';
$text = $update->message->text ?? '';
$date = $update->message->date;
```

### Common Entities

- `Message`, `User`, `Chat`, `CallbackQuery`, `InlineQuery`, `PhotoSize`, `Document`, `Audio`, `Video`, `Contact`, `Location`, and more (400+ classes in `src/Core/Entities/`).
- Each entity extends `Core\Entity` and implements `setEntities()` for nested mapping.
- Unknown properties return `null`; mapped ones create sub-objects automatically.

### Nested Example

```php
// If the message has a location:
$loc = $update->message->location;
$lat = $loc->latitude;   // direct access
$lon = $loc->longitude;
```

---

## 9. Bot API Methods

Any Telegram Bot API method is available via the `Methods` trait. Common examples:

```php
// Send text
$this->sendMessage('Hello world', chat_id: 12345);

// Send photo
$this->sendPhoto('photo_file_id', chat_id: 12345, caption: 'Nice photo');

// Bot getter
$this->getMe(); // BotFullInfo

// Update message
$this->editMessageText('New text', message_id: 42, chat_id: 123);

// Delete message
$this->deleteMessage(message_id: 42, chat_id: 123);
```

### Pattern Signature

```php
public function sendMessage(string $text, ?string $business_connection_id = null, 
    int|string|null $chat_id = null, ...): Message
{
    $args = get_defined_vars();
    unset($args['this']);
    return $this->sender(__FUNCTION__, $args);
}
```

- `null` parameters are automatically omitted.
- `InputFile` triggers `multipart/form-data`.
- The declared `return type` determines the entity mapped automatically.

---

## 10. Webhooks vs Polling — Deep Dive

### Webhook

1. In @BotFather: `Set webhook` → public HTTPS URL.
2. On your server: `php vendor/bin/tgram hook:set https://domain.com/index.php`.
3. Telegram sends POSTs with JSON `update` to your URL.
4. Your `index.php` does: `$bot = new Bot(); $bot->run();`.
5. Validation: `X-Telegram-Bot-Api-Secret-Token` header must be `md5(BOT_SECRET)`.

### Polling

1. `php vendor/bin/tgram poll` (or `poll 5` every 5 seconds).
2. Automatically deletes webhook on startup.
3. Searches updates infinitely.
4. Each update is confirmed (offset advances) after processing.
5. On 429, waits `retry_after` seconds.

### Which to Choose?

| Factor | Webhook | Polling |
|--------|---------|---------|
| Requires HTTPS domain | Yes | No |
| Quick setup | No | Yes |
| Ideal for production | Yes | No (needs supervisor) |
| Ideal for development | No | Yes |
| 429 handling | `retry_after` | `retry_after` |
| Multi-instance | Requires load balancer | Each instance polls independently |

---

## 11. Debugging and Logs

### Configuration

```bash
BOT_DEBUG=true  # in .env
```

### Logs

- Saved in `storage/logs/<name>.log`.
- `development` channel + `debug=true` uses JSON format.
- `Events::logger('name', 'file', $message, $context)`.

### Exception Handler

- `ExceptionHandler` converts PHP errors to `ErrorException`.
- Logs to `storage/logs/date.log` and does `exit(1)`.
- **Careful when testing**: global handlers can interrupt tests. In tests, use `resetTgramConfig()` to reset the Config singleton.

---

## 12. PHPUnit to Pest Migration

Starting from v1.1, tests use **Pest 5.4** instead of PHPUnit.

### Commands

```bash
vendor/bin/pest                # Full suite
vendor/bin/pest --filter Name  # Filter
vendor/bin/pest tests/Unit/   # Specific directory
```

### Conventions (vs PHPUnit)

| PHPUnit | Pest |
|---------|------|
| `public function testX(): void` | `test('human description', function() { ... })` |
| `assertSame('hello', $a)` | `expect($a)->toBe('hello')` |
| `assertInstanceOf(X::class, $a)` | `expect($a)->toBeInstanceOf(X::class)` |
| `assertNull($a)` | `expect($a)->toBeNull()` |
| `$this->expectException(X::class)` | `expect(fn() => ...)->toThrow(X::class, 'msg')` |
| `setUp()` | `beforeEach(function() { ... })` |
| `class XTest extends TestCase` | `describe('X', function() { test(...) })` |

### Base File

`tests/Pest.php` provides `resetTgramConfig(array $cfg = []): void` to reinitialize the Config singleton between tests.

---

## 13. AI Skills

TGram includes auto-installable skills so IA agents (Claude, Codex) understand the SDK.

### Installation

```bash
php vendor/bin/tgram skill
```

### Generated Skills

| File | Content |
|---------|-----------|
| `.claude/skills/tgram/SKILL.md` | SDK patterns: entities, commands, callbacks, keyboards, conversations, middleware. |
| `.claude/skills/tgram-cli/SKILL.md` | CLI workflow: `install`, `register`, `hook:*`, `poll`. |
| `.codex/skills/` (same content) | For Codex and similar agents. |

### `tgram` Skill Content

Covers from entity access to advanced middlewares, with ready-to-use code examples. Agents should read this file before writing or reviewing bot code.

### Refresh

```bash
php vendor/bin/tgram skill --force  # overwrites local edits
```

---

## 14. FAQ - Frequently Asked Questions

### Why don't my commands dispatch?

- Did you run `php vendor/bin/tgram register` after creating them?
- The key in `storage/commands.json` includes `/` (e.g., `/start`), but middleware uses without `/`.

### Why do I get a 403 error in webhook?

- The `X-Telegram-Bot-Api-Secret-Token` header doesn't match `md5(BOT_SECRET)`.
- Check `.env` and re-run `hook:set`.

### Why don't `null` parameters get sent to Telegram?

- `ApiClient::normalizeParams()` discards `null` by design (Telegram rejects them).
- Optionally, pass `http_errors: false` in the client config if you need fine-grained control.

### Why does my conversation reset?

- The conversation cache uses `hash('sha256', "chat:user")`. If you use `:` in negative IDs, switch to hashing.
- Make sure to call `$this->stopConversation()` when finished.

### Can I mix webhook and polling?

- Not recommended. A bot should use one or the other. If you need both, use polling in development and webhook in production.

### How to update from PHPUnit to Pest?

1. `composer remove phpunit/phpunit --no-update`
2. `composer require pestphp/pest ^5.4 --dev`
3. `composer config allow-plugins.pestphp/pest-plugin true`
4. Rewrite test classes to `describe/test/expect` syntax (or use the already migrated files in `tests/Unit/`).
5. Delete `phpunit.xml` if you no longer need it.

---

## 16. Handler System

### What are Handlers?

Handlers in TGram are classes that process updates that don't match any command or callback. They allow you to handle arbitrary messages, inline queries, and other update types with a flexible routing system.

### Handler Structure

```
bot/Handlers/
├── MessageHandler.php
├── InlineQueryHandler.php
└── (your custom handlers)
```

### Required Pattern

```php
namespace Bot\Handlers;

use Mk4U\TGram\Core\Actions\Handlers;
use Mk4U\TGram\Updates\Update;

final class EchoHandler extends Handlers
{
    public function handle(Update $update): void
    {
        $text = $update->message->text ?? '';
        $this->reply("You said: $text");
    }
}
```

### Handler Routing

Handlers are routed based on the update type and optional filters:

- **Message handlers** — Receive any message that doesn't match a command
- **InlineQuery handlers** — Receive inline queries
- **CallbackQuery handlers** — Receive callback queries (if not matched by `#[Callback]`)
- **ChannelPost, ShippingQuery, PreCheckoutQuery, etc.** — Other update types

### Example: Echo Handler

```php
namespace Bot\Handlers;

use Mk4U\TGram\Core\Actions\Handlers;
use Mk4U\TGram\Updates\Update;

final class EchoHandler extends Handlers
{
    public function handle(Update $update): void
    {
        // Get the message text safely
        $text = $update->message->text ?? '';
        $chatId = $update->message->chat->id;
        
        // Reply to the user
        $this->reply("Echo: $text", chat_id: $chatId);
    }
}
```

### Registering Handlers

Handlers are registered in `bot/middleware.php` under the ` handlers` key, or they can be auto-discovered based on their location in the `bot/Handlers/` directory.

```php
return [
    'global' => [],
    'types' => [
        'message' => [
            MessageHandler::class,
        ],
        'callback_query' => [],
    ],
    'commands' => [],
];
```

### Handler Methods

Handlers have access to these useful methods:

- `$this->reply($text)` — Responds to the current chat
- `$this->replyWithMarkdown($text)` — Responds with Markdown parsing
- `$this->replyWithHTML($text)` — Responds with HTML parsing
- `$this->answerInlineQuery($results)` — For inline query handlers
- `$this->getUpdate()` — Gets the full update object
- `$this->arg($index)` — Gets arguments (if applicable)

### Handling Unknown Messages

When a user sends a message that doesn't match any command, and there's no inline button callback, the handler system catches it:

```php
// If user sends "hola" and there's no /start command handler:
// The message handler will be invoked
```

### Handling Inline Queries

```php
namespace Bot\Handlers;

use Mk4U\TGram\Core\Actions\Handlers;
use Mk4U\TGram\Updates\Update;
use Mk4U\TGram\Updates\InlineQuery;
use Mk4U\TGram\Updates\InlineQueryResultArticle;
use Mk4U\TGram\Updates\InlineQueryResultButton;
use Mk4U\TGram\Updates\InputTextMessageContent;

final class SearchHandler extends Handlers
{
    public function handle(Update $update): void
    {
        $query = $update->inlineQuery->query;
        
        $results = [
            InlineQueryResultArticle::make('1')
                ->title('Result 1')
                ->inputMessageContent(InputTextMessageContent::make("You searched for: $query")),
            InlineQueryResultArticle::make('2')
                ->title('Result 2')
                ->inputMessageContent(InputTextMessageContent::make("Another result")),
        ];

        $update->inlineQuery->answer($results);
    }
}
```

### Handler Priority

The handler routing follows this priority order:

1. **Commands** — `#[Command('/name')]` matched first
2. **Callbacks** — `#[Callback('action')]` matched second
3. **Default Handlers** — Caught by the Handler system last

This means:
- If a command matches `#[Command('/start')]`, it will be executed
- If a callback matches `#[Callback('join')]`, it will be executed
- If neither matches, the Handler system processes the update

### Custom Filtering

Handlers can also implement custom filtering logic in their `handle()` method by checking the update properties:

```php
final class AdminHandler extends Handlers
{
    public function handle(Update $update): void
    {
        // Only admins can use this handler
        if (!in_array($update->message->from->id, Config::get('admins'))) {
            return; // Ignore non-admin messages
        }
        
        $this->reply("Admin command executed");
    }
}
```

### Handler vs Middleware

| Handler | Middleware |
|---------|------------|
| Processes a specific update type | Filters/pipes through all updates |
| Has `handle(Update $update): void` | Has `handle(Closure $next): bool` |
| Stops pipeline when done | Must call `$next()` to continue |
| Routes to specific classes | Modifies the pipeline flow |

---

## 17. Additional Resources

- **Repository**: https://github.com/al3x5dev/tgram
- **API Docs**: https://core.telegram.org/bots/api
- **CHANGELOG**: `CHANGELOG.md` in the repo.
- **Issues**: https://github.com/al3x5dev/tgram/issues
- **Packagist**: https://packagist.org/packages/mk4u/tgram

---

## Appendix A: Complete Webhook Bot Flow

```mermaid
flowchart TD
    A[BotFather: Set webhook URL] --> B[Deploy index.php on your server]
    B --> C[Run: php vendor/bin/tgram hook:set https://domain.com/index.php]
    C --> D[Telegram sends POST /update to your URL]
    D --> E[index.php: $bot = new Bot(); $bot->run();]
    E --> F[JSON update received]
    F --> G[Bot::run(): getUpdate() - validate secret header]
    G --> H{type = message?}
    H -- Sí --> I[isCommand()?]
    H -- No --> J[handleMessage() / handleCallback()]
    I -- Sí --> K[Extract command name /regex]
    K --> L[Search in storage/commands.json]
    L --> M[Execute Command->execute()]
    M --> N[Respond with $this->reply() or $this->sendMessage()]
    N --> O[Update confirmed (offset advance)]
    O --> P[Wait for next update]
    J --> O
```

---

## Appendix B: Skills Migration Manual → Automated

**Before** (manual):

1. Create `~/.claude/skills/tgram/SKILL.md` by copying and pasting documentation.
2. Update each time the SDK changed.

**Now** (automatic):

```bash
php vendor/bin/tgram skill
```

Generates files dynamically from the source code. Use `--force` to overwrite local edits.

---

*Document generated by TGram v1.1+ — For IA agents and human developers.*