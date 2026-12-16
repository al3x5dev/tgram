# Installation and Configuration


## Installation

To install **TGram**, make sure you have [Composer](https://getcomposer.org/) installed on your system. Composer is a dependency manager for PHP that will allow you to easily install and manage your project's libraries.

Once you have Composer installed, you can add **TGram** to your project by running the following command in the terminal:

```bash
composer require mk4u/tgram
```


## Configuration

After installing **TGram**, you will need to create a configuration for your bot. The configuration is split in two files:

- **`.env`** (project root) — secrets and environment values.
- **`storage/config.php`** — the config array; it reads from `.env` via `Env::get()`, so it never contains secrets.

> [!NOTE]
> Values already present in the real environment (Docker, CI, systemd) take
> precedence and are never overwritten by `.env`. If all `BOT_*` variables are
> exported by the environment, the `.env` file itself becomes optional.

You have two options for creating them:

### 1. Manual Method

You can create the configuration manually by following these steps:

1. Copy the example environment file and set your values:

   ```bash
   cp .env.example .env
   ```

   ```env
   BOT_TOKEN=your-bot-token
   BOT_SECRET=your_secret_token_here
   BOT_MANAGERS=123456789,985632147
   BOT_DEBUG=true
   ```

2. Create the file `storage/config.php`:

   ```php
   <?php

   use Mk4U\TGram\Env;

   return [
       // your bot token (required)
       'token' => Env::get('BOT_TOKEN', ''),
       // webhook secret token (optional but recommended)
       'secret' => Env::get('BOT_SECRET', null),
       // list of bot admin id's
       'admins' => array_map('intval', array_filter(explode(',', (string) Env::get('BOT_MANAGERS', '')))),
       // http client to use (By default \Mk4U\Http\Client is used)
       'http_client' => new \Mk4U\Http\Client(),
       // cache handling library used (default is mk4u/cache)
       'cache' => \Mk4U\Cache\CacheFactory::create('file', ['dir' => 'storage/cache', 'ttl' => 300]),
       // default message parse mode: HTML, MarkdownV2 (default is 'HTML')
       'parse_mode' => 'HTML',
       // activate dev environment (default is false)
       'debug' => filter_var(Env::get('BOT_DEBUG', false), FILTER_VALIDATE_BOOL),
       // sets the base path of the project
       'abs_path' => dirname(__DIR__),
   ];
   ```

> [!NOTE]
> TGram loads `.env` with `Env::load()` right before requiring `storage/config.php`, so `Env::get()` has the values available when the config array is built. When `hook:set` registers the webhook, TGram sends `md5(secret)` as `secret_token`; Telegram echoes that hash in the `X-Telegram-Bot-Api-Secret-Token` header and TGram validates it against the same hash.

> [!IMPORTANT]
> Use this method only to modify or add some necessary configuration parameters.
> We do not recommend using this method for a clean installation of **TGram**.

### 2. Automatic Method (**_Recommended_**)

**TGram** allows you to generate the configuration file automatically through the command line, in addition to generating the necessary directory structure and other configuration files for its first use.

To do this, run the following command in the terminal:

```bash
php vendor/bin/tgram install
```

This command will guide you through the installation and initial configuration process. Be sure to follow the instructions that will appear in the console to complete the configuration.

> [!NOTE]
> If `storage/config.php` does not exist, running any `hook:*` command automatically triggers the `install` command before performing its own task.

> [!NOTE]
> The secret you enter is saved to `.env` exactly as typed. TGram only hashes it (`md5`) when the webhook is registered.


### Obtain the API Key

Regardless of the method you choose, you will need to get the API Key of your bot. To do so, follow these steps:

- Open Telegram and search for the bot [@BotFather](https://t.me/BotFather).
- Start a conversation with BotFather and use the `/newbot` command to create a new bot.
- Follow the instructions and at the end you will receive an API token. Copy this token and paste it in the `BOT_TOKEN` field of your `.env` file or in the console when prompted.


### Configure the Webhook

In order for your bot to receive updates from Telegram, you will need to set up a webhook. This can be done by running the following command in the terminal:

```bash
php vendor/bin/tgram hook:set https://your-domain.com/webhook
```

If you don't pass a URL, the command will prompt you to enter one. Make sure that this URL is accessible from the Internet and that it points to your server where the bot is hosted.

> [!IMPORTANT]
> When you set the webhook, TGram sends the **MD5 hash** of your `secret` as `secret_token`. Telegram echoes that hash in the `X-Telegram-Bot-Api-Secret-Token` header with every request.

#### Webhook Security

TGram compares the `X-Telegram-Bot-Api-Secret-Token` header with `md5(secret)` on every incoming request. If you configured `BOT_SECRET` in `.env`, the bot rejects any request that doesn't include the correct hash.

> [!IMPORTANT]
> MD5 is a one-way hash, **not encryption**. The hash itself acts as the credential: anyone who learns it can send valid webhook requests. Keep it private, use HTTPS and choose a long random secret.

To disable webhook security, remove the `secret` key (or set it to `null`). After changing the secret, run `hook:set` again so Telegram stores the new hash.

> [!NOTE]
> The webhook URL must use HTTPS. Telegram requires a valid SSL certificate.

> [!IMPORTANT]
> On Linux systems, it is important to configure the permissions for the `storage` directory.

```bash
sudo chown -R www-data:www-data /var/www/html/my_bot/storage
sudo chmod -R 775 /var/www/html/my_bot/storage
```

### Verify Installation

After installation, you can verify your bot is working by running:

```bash
php vendor/bin/tgram hook:about
```

This will display information about your bot including the username and whether the webhook is properly configured.

Once you have configured `storage/config.php` and set up the webhook, you can initialize your bot. Create a `.php` file in the root of your project and add the following code, this will be the starting point of your bot.

```php
require_once 'vendor/autoload.php';

$bot = new \Mk4U\TGram\Bot();
$bot->run();
```

## Project Structure

After installation, your TGram project will have the following structure:

```
tgram-project/
├── bot/
│   ├── Commands/          # Bot commands
│   ├── Callbacks/        # Inline callback handlers
│   ├── Conversations/    # Conversation flows
│   ├── Handlers/         # Update handlers (InlineQuery, ChannelPost, etc.)
│   ├── Middlewares/      # Middleware classes
│   └── middleware.php    # Middleware configuration
├── storage/
│   ├── cache/            # Cache files
│   ├── logs/             # Generated log files
│   ├── config.php        # Bot configuration (reads secrets from .env)
│   ├── commands.json     # Registered commands
│   └── callbacks.json   # Registered callbacks
├── vendor/              # Composer dependencies
├── index.php            # Bot entry point
├── .env                 # Secrets and environment values
└── composer.json        # Dependencies
```

## Core Components

| Component | Description |
|-----------|-------------|
| **Bot** | Main class that handles incoming updates |
| **Commands** | Handle user commands (e.g., /start, /help) |
| **Callbacks** | Handle inline button interactions |
| **Handlers** | Handle special update types (inline queries, channel posts, etc.) |
| **Conversations** | Multi-step conversation flows |
| **Middlewares** | Pre-processing pipeline for updates |