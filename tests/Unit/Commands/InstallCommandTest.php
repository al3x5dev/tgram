<?php

namespace Tests\Unit\Commands;

use Mk4U\TGram\Commands\InstallCommand;
use Mk4U\TGram\Env;
use PHPUnit\Framework\TestCase;

final class InstallCommandTest extends TestCase
{
    private string $originalCwd;
    private string $tempDir;

    protected function setUp(): void
    {
        $this->originalCwd = getcwd();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tgram_install_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir . DIRECTORY_SEPARATOR . 'storage/cache', 0777, true);
        chdir($this->tempDir);
        $this->clearEnv();
    }

    protected function tearDown(): void
    {
        chdir($this->originalCwd);
        @unlink($this->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php');
        @unlink($this->tempDir . DIRECTORY_SEPARATOR . '.env');
        @rmdir($this->tempDir . DIRECTORY_SEPARATOR . 'storage/cache');
        @rmdir($this->tempDir . DIRECTORY_SEPARATOR . 'storage');
        @rmdir($this->tempDir);
        $this->clearEnv();
    }

    private function clearEnv(): void
    {
        foreach (['BOT_TOKEN', 'BOT_SECRET', 'BOT_MANAGERS', 'BOT_DEBUG'] as $key) {
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }

    private function generate(?string $secret): string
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

        return file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php');
    }

    public function testStoresSecretInEnvNotInConfig(): void
    {
        $config = $this->generate('MiSecreto123');
        $env = file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env');

        $this->assertStringNotContainsString('MiSecreto123', $config);
        $this->assertStringContainsString("Env::get('BOT_SECRET', null)", $config);
        $this->assertStringContainsString('BOT_SECRET="MiSecreto123"', $env);
    }

    public function testOmitsSecretWhenNotProvided(): void
    {
        $config = $this->generate(null);

        $this->assertStringNotContainsString("'secret'", $config);
    }

    public function testWritesAdminsAndDebugInEnv(): void
    {
        $this->generate(null);
        $env = file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env');

        $this->assertStringContainsString('BOT_MANAGERS="123456789"', $env);
        $this->assertStringContainsString('BOT_DEBUG="false"', $env);
    }

    public function testGeneratedConfigIsLoadable(): void
    {
        $this->generate('MiSecreto123');
        Env::load($this->tempDir . DIRECTORY_SEPARATOR . '.env');

        $cfg = require $this->tempDir . DIRECTORY_SEPARATOR . 'storage/config.php';

        $this->assertSame('1234567890:ABCdefGHIjklMNOpqrsTUVwxyz', $cfg['token']);
        $this->assertSame('MiSecreto123', $cfg['secret']);
        $this->assertSame([123456789], $cfg['admins']);
        $this->assertFalse($cfg['debug']);
        $this->assertSame(realpath($this->tempDir), realpath($cfg['abs_path']));
    }
}
