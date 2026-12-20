<?php

use Mk4U\TGram\Commands\InstallCommand;
use Mk4U\TGram\Env;

/**
 * Per-test state (original cwd and temp directory) plus helpers that replace
 * the old test class' private methods.
 */
function installTestState(): object
{
    static $state = null;

    return $state ??= new stdClass();
}

function installClearEnv(): void
{
    foreach (['BOT_TOKEN', 'BOT_SECRET', 'BOT_MANAGERS', 'BOT_DEBUG'] as $key) {
        unset($_ENV[$key], $_SERVER[$key]);
    }
}

function installGenerate(?string $secret): string
{
    $command = new InstallCommand();
    $method = new \ReflectionMethod($command, 'generateConfigData');
    $method->invoke(
        $command,
        '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
        $secret,
        '123456789',
        'false'
    );

    return file_get_contents(
        installTestState()->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php'
    );
}

beforeEach(function () {
    $state = installTestState();

    $state->originalCwd = getcwd();
    $state->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'tgram_install_' . bin2hex(random_bytes(6));
    mkdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage/cache', 0777, true);
    chdir($state->tempDir);
    installClearEnv();
});

afterEach(function () {
    $state = installTestState();

    chdir($state->originalCwd);
    @unlink($state->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php');
    @unlink($state->tempDir . DIRECTORY_SEPARATOR . '.env');
    @rmdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage/cache');
    @rmdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage');
    @rmdir($state->tempDir);
    installClearEnv();
});

describe('InstallCommand', function () {
    test('stores the secret in .env, not in config', function () {
        $config = installGenerate('MiSecreto123');
        $env = file_get_contents(
            installTestState()->tempDir . DIRECTORY_SEPARATOR . '.env'
        );

        expect($config)->not->toContain('MiSecreto123')
            ->and($config)->toContain("Env::get('BOT_SECRET', null)")
            ->and($env)->toContain('BOT_SECRET="MiSecreto123"');
    });

    test('omits the secret when none is provided', function () {
        expect(installGenerate(null))->not->toContain("'secret'");
    });

    test('writes admins and debug to .env', function () {
        installGenerate(null);
        $env = file_get_contents(
            installTestState()->tempDir . DIRECTORY_SEPARATOR . '.env'
        );

        expect($env)->toContain('BOT_MANAGERS="123456789"')
            ->and($env)->toContain('BOT_DEBUG="false"');
    });

    test('the generated config is loadable', function () {
        installGenerate('MiSecreto123');
        $tempDir = installTestState()->tempDir;
        Env::load($tempDir . DIRECTORY_SEPARATOR . '.env');

        $cfg = require ($tempDir . DIRECTORY_SEPARATOR . 'storage/config.php');

        expect($cfg['token'])->toBe('1234567890:ABCdefGHIjklMNOpqrsTUVwxyz')
            ->and($cfg['secret'])->toBe('MiSecreto123')
            ->and($cfg['admins'])->toBe([123456789])
            ->and($cfg['debug'])->toBeFalse()
            ->and(realpath($cfg['abs_path']))->toBe(realpath($tempDir));
    });
});
