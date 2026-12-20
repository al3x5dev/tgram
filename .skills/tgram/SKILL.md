name: tgram
description: Build Telegram bots in PHP with the TGram SDK (mk4u/tgram). Use when writing, reviewing or debugging PHP code that uses Mk4U\TGram classes, Telegram updates, commands, callbacks, keyboards, conversations, handlers, middleware or Bot API methods.
--

# TGram PHP SDK

TGram is a lightweight, framework-agnostic Telegram Bot API SDK for PHP 8.5+ (Bot API 10.5). It maps every Telegram API response to a dynamic entity object, provides attribute-driven commands/callbacks, conversations, handlers, a middleware pipeline, rich-message builders, a keyboard factory, webhook secret validation and a Symfony Console CLI.

## Quick orientation

| Need | Class / file |
|------|--------------|
| Receive updates and route them | `Mk4U\TGram\Bot` (`$bot->run()`) |
| Read data from an update | Entities in `Mk4U\TGram\Core\Entities` (`$update->message->from->first_name`) |
| Any Bot API call | `Mk4U\TGram\Core\Methods` trait (`$this->sendMessage(...)`, `$this->reply(...)`) |
| Text command | Class extending `Core\Actions\Commands` with `#[Command('/name')]` |
| Inline button action | Class extending `Core\Actions\Callbacks` with `#[Callback('action')]` |
| Multi-step flow | Class extending `Core\Actions\Conversations` |
| Non-message update | Class extending `Core\Actions\Handlers` |
| Filter updates | Class extending `Core\Actions\Middlewares` |
| Inline/reply keyboards | `Core\Factories\Keyboard`, `Keyboard\InlineButton`, `Keyboard\ReplyButton` |
| Rich messages | `Core\Factories\RichMessage`, `Rich\Block`, `Rich\Table`, `Core\Text::rich*()` |
| Config / secrets | `Mk4U\TGram\Config`, `Env` (secrets in `.env`, never in config files) |

## Core patterns

### Entity access (no getters needed)

```php
$chatId = $update->message->chat->id;
$name   = $update->message->from->first_name ?? '';
$text   = $update->message->text ?? [];
```

Properties are snake_case and dynamic; unknown keys return `null`. The old `getFoo()` magic getters are deprecated — never introduce them.

### Command

```php
namespace Bot\Commands;

use Mk4U\TGram\Attributes\Command;
use Mk4U\TGram\Core\Actions\Commands;

#[Command('/start')]
final class Start extends Commands
{
    public function execute(): void
    {
        $this->reply('Welcome!');       // replies to the current chat
        $name = $this->arg(0);          // first argument after /start
    }

    public static function description(): string
    {
        return 'Start the bot';
    }
}
```

Every command needs `execute(): void`, `static description(): string`, and a `#[Command]` attribute. After adding or renaming one, run `php vendor/bin/tgram register` to rebuild `storage/commands.json`.

### Callback with a parameter

```php
#[Callback('join')]
final class Join extends Callbacks
{
    public function execute(): void
    {
        $id = $this->getParam();   // from callback_data "join|42"
        $this->reply("Joined $id");
    }
}
```

Routing tries the exact `callback_data` first, then splits on `|`: the first segment is the action key, the rest is the parameter.

### Keyboard button

```php
use Mk4U\TGram\Core\Factories\Keyboard;
use Mk4U\TGram\Core\Factories\Keyboard\InlineButton;

$markup = Keyboard::inline()
    ->row(InlineButton::make('Join')->callback('join|42'))
    ->build();

$this->reply('Choose:', ['reply_markup' => $markup]);
```

### Conversation step

```php
final class Signup extends Conversations
{
    public function start(): void
    {
        $this->ask('Your name?', 'name');
    }

    public function name(): void
    {
        $this->reply('Hi ' . $this->update->message->text);
        $this->stopConversation();
    }
}
```

Conversation state is cached per `chat + user` using a PSR-16-safe hash key.

### Middleware

```php
public function handle(Closure $next)
{
    if (!$allowed) {
        return $this->abort('Not allowed'); // stops the pipeline
    }
    return $next();                         // continue
}
```

Order: global → update type → command name (without `/`) from `bot/middleware.php`.

### Rich Messages

```php
use Mk4U\TGram\Core\Factories\RichMessage;
use Mk4U\TGram\Core\Factories\Rich\Block;
use Mk4U\TGram\Core\Factories\Rich\Button;
use Mk4U\TGram\Core\Factories\Rich\Table;

$msg = RichMessage::make()
    ->block(Block::title('📋 Pedido'))
    ->block(Block::divider())
    ->block(Block::section('Cliente: Juan Pérez'))
    ->block(Block::section('Producto: Libro "El Principito"'))
    ->block(Block::actions(
        Button::url('Ver en web', 'https://example.com/pedido'),
        Button::postback('Confirmar', 'order_confirm|yes')
    ))
    ->build();

$this->reply('Tu pedido:', ['reply_markup' => $msg]);
```

### Entities — Mapeo dinámico de respuestas de Telegram

TGram mapea cada respuesta de la API a objetos dinámicos. **Nunca** uses los getters mágicos `getFoo()` (están marcados `#[\\Deprecated]`).

```php
$update = $bot->getLastUpdate(); // o recibe por webhook/polling

$chatId = $update->message->chat->id;
$fromName = $update->message->from->first_name ?? '';
$text = $update->message->text ?? '';
$date = $update->message->date;
```

### Bot API methods

```php
// Enviar texto
$this->sendMessage('Hola mundo', chat_id: 12345);

// Enviar foto
$this->sendPhoto('photo_file_id', chat_id: 12345, caption: 'Bonita foto');

// Getter de bot
$this->getMe(); // BotFullInfo

// Actualizar mensaje
$this->editMessageText('Nuevo texto', message_id: 42, chat_id: 123);

// Eliminar mensaje
$this->deleteMessage(message_id: 42, chat_id: 123);
```

### Webhooks vs Polling

- **Webhook**: `php vendor/bin/tgram hook:set https://example.com/index.php`
- **Polling**: `php vendor/bin/tgram poll [segundos]`

### Gotchas

- `Config` is a singleton initialized once with `token` + `abs_path`.
- Secrets live in `.env`; real environment variables override `.env`.
- `storage/commands.json` keys include `/`; middleware command keys do not.
- Unknown update types throw `BotException`; register a `Handler` for them.
- Use `mk4u/cache` v1 compatible keys: only `[A-Za-z0-9_.]` are allowed.
- Never edit `vendor/`, `.env`, or generated files under `storage/cache|logs`.

## More detail

Read `docs/*.md` for each feature (commands, callbacks, conversation, handler, middlewares, keyboards, format, rich-message-examples, methods, cli, install). Use the `tgram-cli` skill for the terminal workflow.

## Skill topics

- SDK usage patterns for agents
- Command and callback attributes
- Conversation flow with cache
- Middleware pipeline
- Rich message building
- Entity access patterns
- Webhook and polling configurations

SKILL;