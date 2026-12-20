name: tgram-cli
description: Use the TGram PHP SDK command line tool (php vendor/bin/tgram) to install a bot, scaffold commands/callbacks/handlers/middlewares, register routes, configure webhooks, run long polling and install AI skills.
--

# TGram CLI

The CLI is installed with the package as `php vendor/bin/tgram` (or the local
`tgram` script in the SDK repository). It wraps Symfony Console commands.

## Commands

| Command | Purpose |
|---------|---------|
| `install` | Create `.env`, `storage/config.php`, middlewares, default commands, autoload mapping, AI skills and command registry. |
| `register` | Rebuild `storage/commands.json` and `storage/callbacks.json` after adding/renaming `#[Command]` or `#[Callback]` classes. |
| `command` | Scaffold a class in `bot/Commands` (supports subfolders like `Users/Admin/Start`). |
| `callback` | Scaffold a class in `bot/Callbacks`. |
| `conversation` | Scaffold a class in `bot/Conversations`. |
| `handler` | Scaffold a class in `bot/Handlers`. |
| `middleware` | Scaffold a class in `bot/Middlewares`. |
| `hook:set [url]` | Set the webhook; sends `md5(BOT_SECRET)` as `secret_token`. Re-run after changing the secret. |
| `hook:info` | Show current webhook status. |
| `hook:about` | Show bot info (`getMe`). |
| `hook:delete` | Remove the webhook. |
| `poll [seconds]` | Long polling (default 3s). Deletes the webhook on startup; handles 429 via `retry_after`. |
| `skill` | Install/create TGram skills for AI coding agents. |
| `cli` | Developer-only command generator (available only when running from the SDK source, not from `vendor/`). |

## Workflow notes

- `install` is interactive: it asks for the bot token, optional secret token,
  admin IDs and debug mode. It preserves other `.env` keys and appends/updates
  only `BOT_*` entries. If the secret changes, run `hook:set` again.
- The generated `storage/config.php` reads values via `Env::get()`; do not put
  real tokens in it. Real environment variables win over `.env`.
- `install` adds the `Bot\\` → `bot/` PSR-4 mapping to the consumer
  `composer.json` and runs `composer dump-autoload`.
- Always run `register` (or re-run `install`) after creating or renaming a
  command/callback; otherwise Telegram updates will not dispatch to it.
- `hook:*` commands auto-run `install` if `storage/config.php` is missing.
- `poll` is a long-running process; use a supervisor in production. It
  automatically retries `hook:delete` on `409 Conflict`.
- `skills` never overwrites existing skill files unless `--force` is passed, so
  it is safe to run after upgrades. It also creates or updates an `AGENTS.md`
  section pointing agents at the installed skills.

## AI skills installed

- `.claude/skills/tgram/SKILL.md` — SDK usage patterns for Claude Code.
- `.claude/skills/tgram-cli/SKILL.md` — CLI workflow.
- `.codex/skills/` contains the same skills for Codex and other agents that read that directory.

Agents should read the `tgram` skill when writing bot code and the `tgram-cli`
skill when running setup/deployment commands. See `AGENTS.md` in the project
root for the repository-specific rules.

SKILL;