# TGram PHP

[![API Version](https://img.shields.io/badge/Bot%20API-10.5-32a2da?style=for-the-badge&logo=Telegram)](https://core.telegram.org/bots/api#november-22-2026)
[![Version](https://img.shields.io/github/v/release/al3x5dev/tgram?include_prereleases-blue&style=for-the-badge&color=blue)](https://packagist.org/packages/mk4u/tgram)
[![License](https://img.shields.io/github/license/al3x5dev/tgram?style=for-the-badge)](https://github.com/al3x5dev/tgram/blob/main/LICENSE)
[![PHP](https://img.shields.io/badge/php-8.5+-green?style=for-the-badge&logo=php&color=blue)](https://php.net/)


**Telegram Bot API SDK for PHP.**

A lightweight PHP SDK for building Telegram bots with a simple, expressive API
and minimal dependencies. Covers the Telegram Bot API (v10.5) with first-class
entities and developer-friendly tooling:

- **Entity system** — every API response is mapped to an object with dynamic properties: `$message->from->first_name`.
- **Attribute-driven commands & callbacks** — `#[Command('/start')]`,
  `#[Callback('action')]` with argument parsing.
- **All update types** — commands, callbacks, handlers, conversations and a
  middleware pipeline.
- **Rich messages** — `Text`, `RichMessage` and `Block`
  builders for beautiful messages.
- **Keyboard factory** — fluent inline & reply keyboards
  (`Keyboard::inline()`, `Keyboard::reply()`).
- **Webhook security** — `X-Telegram-Bot-Api-Secret-Token` validation.
- **Built-in CLI** — install, scaffold and manage your bot from the terminal.

> [!NOTE]
> Before you start creating code, you must have created your bot in Telegram.
> [Here's how to do it](https://core.telegram.org/bots/features#creating-a-new-bot).

## Ecosystem

| Package | What it is |
|---------|------------|
| [**tgram**](https://github.com/al3x5dev/tgram) | Core SDK — pure PHP 8.5+, framework-agnostic. This repository. |
| [**larabot**](https://github.com/al3x5dev/larabot) | Laravel wrapper built on tgram — Artisan commands, service provider, `config/bot.php` and `.env` support. |

Use **tgram** standalone in any PHP project, or **larabot** inside Laravel
and drive the same bot with `php artisan tgram:*`.

## Requirements

- PHP >= 8.5

## Installation

```bash
composer require mk4u/tgram
```

## Quick start

1. Copy `.env.example` to `.env` and set your values:

```env
BOT_TOKEN=your-bot-token
BOT_SECRET=your-secret-token
BOT_MANAGERS=123456789,985632147
BOT_DEBUG=false
```

2. Create `storage/config.php` that reads it (or just run `php vendor/bin/tgram install` and answer the prompts):

```php
<?php

use Mk4U\TGram\Env;

return [
    // your bot token (required)
    'token'      => Env::get('BOT_TOKEN', ''),
    // webhook secret token (optional but recommended)
    'secret'     => Env::get('BOT_SECRET', null),
    // list of bot admin id's
    'admins'     => array_map('intval', array_filter(explode(',', (string) Env::get('BOT_MANAGERS', '')))),
    'parse_mode' => 'HTML',
    // activate dev environment (default is false)
    'debug'      => filter_var(Env::get('BOT_DEBUG', false), FILTER_VALIDATE_BOOL),
    // sets the base path of the project
    'abs_path'   => dirname(__DIR__),
];
```

> Secrets live in `.env`, never in `storage/config.php`. `Env::load()` parses `.env` before the config file is required, so `Env::get()` always has the values at hand. If a variable already exists in the real environment (Docker, CI, systemd), it wins and `.env` will not overwrite it — which also means the `.env` file is optional when the `BOT_*` values are exported by the environment. TGram sends `md5(secret)` to Telegram when you run `hook:set` and validates the webhook header with the same hash. See [webhook security](docs/install.md#webhook-security).

3. Create your entry point (`index.php`):

```php
require_once 'vendor/autoload.php';

use Mk4U\TGram\Bot;

$bot = new Bot();
$bot->run();
```

4. Define a command in `bot/Commands/Start.php`:

```php
namespace Bot\Commands;

use Mk4U\TGram\Core\Actions\Commands;
use Mk4U\TGram\Attributes\Command;

#[Command('/start')]
class Start extends Commands
{
    public function execute(): void
    {
        $this->reply('Hey there! Welcome to our bot!');
    }

    public static function description(): string
    {
        return 'Start Command to get you started';
    }
}
```

5. Register your commands:

```bash
php vendor/bin/tgram register
```

6. Choose how your bot receives updates:

   - **Webhook** (recommended for production — requires a public HTTPS URL):

     ```bash
     php vendor/bin/tgram hook:set https://your-domain.com/index.php
     ```

   - **Long polling** (no public URL needed — runs forever in the terminal):

     ```bash
     php vendor/bin/tgram poll
     ```

## Documentation

- [Installation and configuration](docs/install.md)
- [Command line interface](docs/cli.md)
- [Available methods](docs/methods.md)
- [Sending files](docs/methods.md#sending-files)
- [Command system](docs/commands.md)
- [Callbacks](docs/callbacks.md)
- [Handler system](docs/handler.md)
- [Conversation flow](docs/conversation.md)
- [Keyboards](docs/keyboards.md)
- [Message format](docs/format.md)
- [Events logger](docs/logger.md)
- [Middlewares](docs/middlewares.md)
- [Rich messages](docs/rich-message-examples.md)
- [AI skills guide](docs/ai-skill-guide.md)

## License

[MIT](LICENSE)
