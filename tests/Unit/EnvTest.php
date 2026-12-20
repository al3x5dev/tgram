<?php

use Mk4U\TGram\Env;
use Mk4U\TGram\Exceptions\BotException;

/**
 * Shared state for the Env tests: temp files created during a test and the
 * environment keys that must be cleaned afterwards.
 */
function envTestState(): object
{
    static $state = null;

    return $state ??= new stdClass();
}

function envTestKeys(): array
{
    return [
        'BOT_TOKEN', 'BOT_SECRET', 'BOT_MANAGERS', 'BOT_DEBUG',
        'EXTRA', 'EMPTY', 'QUOTED', 'WITH_EXPORT',
    ];
}

function envTestFile(string $content): string
{
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'tgram_env_' . bin2hex(random_bytes(6)) . '.env';
    file_put_contents($file, $content);
    envTestState()->files[] = $file;

    return $file;
}

beforeEach(function () {
    envTestState()->files = [];
});

afterEach(function () {
    $state = envTestState();

    foreach ($state->files as $file) {
        @unlink($file);
    }
    $state->files = [];

    foreach (envTestKeys() as $key) {
        unset($_ENV[$key], $_SERVER[$key]);
    }
});

describe('Env', function () {
    test('loads quoted values without the quotes', function () {
        Env::load(envTestFile(
            "BOT_TOKEN=\"1234567890:ABCdefGHIjklMNOpqrsTUVwxyz\"\n"
            . "BOT_SECRET=\"MiSecreto123\"\n"
        ));

        expect(Env::get('BOT_TOKEN'))->toBe('1234567890:ABCdefGHIjklMNOpqrsTUVwxyz')
            ->and(Env::get('BOT_SECRET'))->toBe('MiSecreto123');
    });

    test('generated webhook URL is well formed', function () {
        Env::load(envTestFile("BOT_TOKEN=\"1234567890:ABCdefGHIjklMNOpqrsTUVwxyz\"\n"));

        $url = 'https://api.telegram.org/bot' . Env::get('BOT_TOKEN', '') . '/';

        expect($url)->not->toContain('"')
            ->and(filter_var($url, FILTER_VALIDATE_URL))->not->toBeFalse();
    });

    test('keeps equals signs inside values', function () {
        Env::load(envTestFile("EXTRA=abc=def=ghi\n"));

        expect(Env::get('EXTRA'))->toBe('abc=def=ghi');
    });

    test('handles single quotes and empty values', function () {
        Env::load(envTestFile("QUOTED='mi secreto'\nEMPTY=\n"));

        expect(Env::get('QUOTED'))->toBe('mi secreto')
            ->and(Env::get('EMPTY'))->toBe('');
    });

    test('skips comments, blank and malformed lines without warnings', function () {
        Env::load(envTestFile(
            "# comentario\n\nBOT_DEBUG=false\nESTA_LINEA_NO_TIGNE_IGUAL\n#otro\n"
        ));

        expect(Env::get('BOT_DEBUG'))->toBe('false')
            ->and(Env::get('ESTA_LINEA_NO_TIGNE_IGUAL'))->toBeNull();
    });

    test('supports the export prefix', function () {
        Env::load(envTestFile("export WITH_EXPORT=valor\n"));

        expect(Env::get('WITH_EXPORT'))->toBe('valor');
    });

    test('handles CRLF line endings', function () {
        Env::load(envTestFile("BOT_MANAGERS=123456789,985632147\r\nBOT_DEBUG=false\r\n"));

        expect(Env::get('BOT_MANAGERS'))->toBe('123456789,985632147')
            ->and(Env::get('BOT_DEBUG'))->toBe('false');
    });

    test('get returns the default when missing', function () {
        expect(Env::get('NO_EXISTE', 'fallback'))->toBe('fallback')
            ->and(Env::get('NO_EXISTE'))->toBeNull();
    });

    test('load throws when the file does not exist', function () {
        expect(fn () => Env::load(
            sys_get_temp_dir() . '/no_existe_' . bin2hex(random_bytes(6)) . '.env'
        ))->toThrow(BotException::class, 'The .env file could not be found.');
    });
});
