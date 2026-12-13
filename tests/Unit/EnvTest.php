<?php

namespace Tests\Unit;

use Mk4U\TGram\Env;
use Mk4U\TGram\Exceptions\BotException;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    private const KEYS = [
        'BOT_TOKEN', 'BOT_SECRET', 'BOT_MANAGERS', 'BOT_DEBUG',
        'EXTRA', 'EMPTY', 'QUOTED', 'WITH_EXPORT',
    ];

    /** @var string[] */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        $this->files = [];

        foreach (self::KEYS as $key) {
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }

    private function envFile(string $content): string
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'tgram_env_' . bin2hex(random_bytes(6)) . '.env';
        file_put_contents($file, $content);
        $this->files[] = $file;

        return $file;
    }

    public function testLoadsQuotedValuesWithoutQuotes(): void
    {
        Env::load($this->envFile(
            "BOT_TOKEN=\"1234567890:ABCdefGHIjklMNOpqrsTUVwxyz\"\n"
            . "BOT_SECRET=\"MiSecreto123\"\n"
        ));

        $this->assertSame('1234567890:ABCdefGHIjklMNOpqrsTUVwxyz', Env::get('BOT_TOKEN'));
        $this->assertSame('MiSecreto123', Env::get('BOT_SECRET'));
    }

    public function testGeneratedWebhookUrlIsWellFormed(): void
    {
        Env::load($this->envFile("BOT_TOKEN=\"1234567890:ABCdefGHIjklMNOpqrsTUVwxyz\"\n"));

        $url = 'https://api.telegram.org/bot' . Env::get('BOT_TOKEN', '') . '/';

        $this->assertStringNotContainsString('"', $url);
        $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
    }

    public function testKeepsEqualsSignsInsideValues(): void
    {
        Env::load($this->envFile("EXTRA=abc=def=ghi\n"));

        $this->assertSame('abc=def=ghi', Env::get('EXTRA'));
    }

    public function testHandlesSingleQuotesAndEmptyValues(): void
    {
        Env::load($this->envFile("QUOTED='mi secreto'\nEMPTY=\n"));

        $this->assertSame('mi secreto', Env::get('QUOTED'));
        $this->assertSame('', Env::get('EMPTY'));
    }

    public function testSkipsCommentsBlankAndMalformedLinesWithoutWarnings(): void
    {
        Env::load($this->envFile(
            "# comentario\n\nBOT_DEBUG=false\nESTA_LINEA_NO_TIGNE_IGUAL\n#otro\n"
        ));

        $this->assertSame('false', Env::get('BOT_DEBUG'));
        $this->assertNull(Env::get('ESTA_LINEA_NO_TIGNE_IGUAL'));
    }

    public function testSupportsExportPrefix(): void
    {
        Env::load($this->envFile("export WITH_EXPORT=valor\n"));

        $this->assertSame('valor', Env::get('WITH_EXPORT'));
    }

    public function testHandlesCrLfLineEndings(): void
    {
        Env::load($this->envFile("BOT_MANAGERS=123456789,985632147\r\nBOT_DEBUG=false\r\n"));

        $this->assertSame('123456789,985632147', Env::get('BOT_MANAGERS'));
        $this->assertSame('false', Env::get('BOT_DEBUG'));
    }

    public function testGetReturnsDefaultWhenMissing(): void
    {
        $this->assertSame('fallback', Env::get('NO_EXISTE', 'fallback'));
        $this->assertNull(Env::get('NO_EXISTE'));
    }

    public function testLoadThrowsWhenFileDoesNotExist(): void
    {
        $this->expectException(BotException::class);
        $this->expectExceptionMessage('The .env file could not be found.');

        Env::load(sys_get_temp_dir() . '/no_existe_' . bin2hex(random_bytes(6)) . '.env');
    }
}
