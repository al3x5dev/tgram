<?php

use Mk4U\TGram\Commands\HookSetCommand;
use Mk4U\TGram\Config;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Fixtures\RecordingHttpClient;

/**
 * Per-test state: original cwd, temp directory and the recording HTTP client.
 */
function hookSetTestState(): object
{
    static $state = null;

    return $state ??= new stdClass();
}

beforeEach(function () {
    $state = hookSetTestState();

    $state->originalCwd = getcwd();
    $state->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'tgram_hook_' . bin2hex(random_bytes(6));
    mkdir($state->tempDir, 0777, true);
    mkdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage/cache', 0777, true);
    file_put_contents(
        $state->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php',
        "<?php\nreturn [];\n"
    );
    chdir($state->tempDir);

    $state->http = new RecordingHttpClient();
    resetTgramConfig([
        'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
        'secret' => 'MiSecreto123',
        'abs_path' => $state->tempDir,
        'http_client' => $state->http,
    ]);
});

afterEach(function () {
    $state = hookSetTestState();

    chdir($state->originalCwd);
    @unlink($state->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php');
    @rmdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage/cache');
    @rmdir($state->tempDir . DIRECTORY_SEPARATOR . 'storage');
    @rmdir($state->tempDir);
});

describe('HookSetCommand', function () {
    test('sends the MD5 hash as the secret token', function () {
        $tester = new CommandTester(new HookSetCommand());

        $status = $tester->execute(['url' => 'https://example.com/webhook']);
        $http = hookSetTestState()->http;

        expect($status)->toBe(0)
            ->and($http->url)->toContain('setWebhook')
            ->and($http->options['form_params']['secret_token'])->toBe(md5('MiSecreto123'));
    });

    test('omits the secret token when none is configured', function () {
        Config::set('secret', null);
        $tester = new CommandTester(new HookSetCommand());

        $status = $tester->execute(['url' => 'https://example.com/webhook']);
        $http = hookSetTestState()->http;

        expect($status)->toBe(0)
            ->and($http->options['form_params'])->not->toHaveKey('secret_token');
    });
});
