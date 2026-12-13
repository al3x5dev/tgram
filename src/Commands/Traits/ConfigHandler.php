<?php

namespace Mk4U\TGram\Commands\Traits;

use Mk4U\TGram\Config;
use Mk4U\TGram\Env;
use Mk4U\TGram\Exceptions\BotException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

trait ConfigHandler
{
    protected const directories = [
        'storage/logs',
        'storage/cache',
        'bot/Callbacks',
        'bot/Commands',
        'bot/Conversations',
        'bot/Middlewares',
    ];

    /**
     * Retorna ubicacion del archivo de configuracion
     */
    public static function configFile(): string
    {
        $storageDir = getcwd() . DIRECTORY_SEPARATOR .'storage/';
        if (is_dir($storageDir)) {
            return $storageDir.'config.php';
        }
        throw new BotException(sprintf('Directory "%s" was not created', $storageDir));
        
    }

    /**
     * Retorna ubicacion del archivo .env
     */
    public static function envFile(): string
    {
        return getcwd() . DIRECTORY_SEPARATOR . '.env';
    }

    /**
     * Retorna ubicacion del archivos middlewares
     */
    public static function mwFile(?string $path=null): string
    {
        if(empty($path)){
            return getcwd() . DIRECTORY_SEPARATOR . 'bot/middleware.php';
        }
        return getcwd().DIRECTORY_SEPARATOR . "bot/$path";
    }

    /**
     * Ejecuta comando install en caso de no encontrar el archivo config.php
     */
    protected function runInstall(): int
    {
        if (!file_exists(self::configFile())) {
            return $this
                ->getApplication()
                ->find('install')
                ->run(
                    new ArrayInput([]),
                    new ConsoleOutput()
                );
        }
        return 0;
    }

    /**
     * Carga la configuracion
     */
    public static function load(string $file): void
    {
        if (!file_exists($file)) {
            throw new \RuntimeException('Configuration file does not exist: ' . $file);
        }
        Env::load(self::envFile());
        Config::init(require $file);
    }
}
