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

## 15. Handler System

Telegram updates that don't match commands or callbacks are processed by the Handler System. While `message` and `callback_query` updates are handled automatically by TGram's command and callback systems, other update types require dedicated handlers.

### What are Handlers?

Handlers process specific types of Telegram updates beyond standard messages and commands. They are designed to manage specialized events that occur in Telegram interactions.

### Creating handlers

Generate handler scaffolding with:

```bash
php vendor/bin/tgram handler
```

This creates a new handler in `bot/Handlers/`.

### Basic handler structure

```php
namespace Bot\Handlers;

use Mk4U\TGram\Core\Actions\Handlers;

class ChannelPost extends Handlers
{
    public function execute(): void
    {
        $post  = $this->update->channel_post;
        $chatId = $post->chat->id;

        $this->sendMessage($chatId, 'New channel post: ' . $post->text);
    }
}
```

### InlineQuery Handler Example

The InlineQuery handler allows your bot to respond to inline queries. Users can search for content directly in any chat by typing `@yourbot query`.

```php
namespace Bot\Handlers;

use Mk4U\TGram\Core\Actions\Handlers;
use Mk4U\TGram\Core\Entities\InlineQueryResultPhoto;
use Mk4U\TGram\Core\Entities\InlineQueryResultArticle;

class InlineQuery extends Handlers
{
    public function execute(): void
    {
        $query = $this->update->inline_query;
        $queryId = $query->id;
        $queryText = $query->query ?? '';
        $offset = (int) ($query->offset ?? 0);

        $results = [
            InlineQueryResultArticle::make('1')
                ->title('Resultado')
                ->inputMessageContent(InputTextMessageContent::make("Encontraste: $queryText")),
            InlineQueryResultArticle::make('2')
                ->title('Otro resultado')
                ->inputMessageContent(InputTextMessageContent::make("Más resultados")),
        ];

        $this->answerInlineQuery($queryId, $results, 300, false);
    }
}
```

### Supported Handler Types

TGram supports the following handler types, mapping directly to Telegram update types:

| Handler Class | Telegram Update Type | Description |
|---------------|----------------------|-------------|
| `ChannelPost.php` | `channel_post` | New messages in channels |
| `EditedChannelPost.php` | `edited_channel_post` | Edited messages in channels |
| `MyChatMember.php` | `my_chat_member` | Bot's member status changes |
| `ChatMember.php` | `chat_member` | Group member status changes |
| `Poll.php` | `poll` | Poll state changes |
| `PollAnswer.php` | `poll_answer` | User responses to polls |
| `ShippingQuery.php` | `shipping_query` | Shipping information requests |
| `PreCheckoutQuery.php` | `pre_checkout_query` | Payment confirmation requests |
| `ChatJoinRequest.php` | `chat_join_request` | Requests to join protected groups |
| `InlineQuery.php` | `inline_query` | Inline search requests |
| `ChosenInlineResult.php` | `chosen_inline_result` | Selected inline result |
| `EditedMessage.php` | `edited_message` | Edited messages in private chats |

> **Nota:** Regular `message` updates are handled by the Command system, and `callback_query` updates are handled by the Callback system.

> **[TIP]** Any update type listed in the [Telegram Bot API Updates](https://core.telegram.org/bots/api#update) object is supported. Add a class in `bot/Handlers/` whose name matches the PascalCase version of the update field (e.g. `business_message` → `BusinessMessage`) and access its data through `$this->update-><field>`.

### Handler Execution Flow

TGram routes updates using this resolution logic:

```php
private function resolveHandler(string $type): void
{
    // Convert update type to PascalCase
    $handler = preg_replace_callback('/_([a-z])/', function ($match) {
        return strtoupper($match[1]);
    }, $type);

    // Build handler class
    $class = 'Bot\\Handlers\\' . ucfirst($handler);
    classValidator($class, Handlers::class, 'Handler');

    (new $class($this->update))->execute();
}
```

That is, the update type `channel_post` maps to the class `Bot\Handlers\ChannelPost`, `my_chat_member` to `Bot\Handlers\MyChatMember`, and so on.

### Key Features

1. **Automatic Registration**: 
   - Handlers are auto-registered when placed in `bot/Handlers/`
   - No manual registration required

2. **Update Access**: 
   ```php
   $this->update->channel_post;      // Channel posts
   $this->update->my_chat_member;    // Membership changes
   $this->update->poll;              // Active polls
   ```

3. **Response Methods**: 
   ```php
   $this->reply("Basic response");

   $shippingQuery = $this->update->shipping_query;
   $this->answerShippingQuery($shippingQuery->id, true);

   $post = $this->update->channel_post;
   $this->sendDocument($post->chat->id, 'file.pdf');
   ```

### Best Practices

1. **Single Responsibility**: One handler per update type
2. **Error handling**: Wrap operations in try/catch blocks
3. **Logging**: Implement logging for important events
4. **Naming**: Use descriptive names matching Telegram's update types
5. **Efficiency**: Keep handlers lightweight and delegate complex operations to services

### When to Use Handlers

- Processing channel content
- Handling group membership changes
- Managing payments and shipping
- Tracking poll responses
- Tracking group join requests
- Handling inline search results

---

## 16. AI Skills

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

## 16. FAQ - Frequently Asked Questions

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