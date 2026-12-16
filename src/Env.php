<?php

namespace Mk4U\TGram;

use Mk4U\TGram\Exceptions\BotException;

/**
 * Manejo de variables de entorno de TGram
 */
final class Env
{
    /**
     * Establece una variable de entorno
     **/
    private static function set(?string $key, mixed $value): void
    {
        $_ENV[$key] = $value;
    }

    /**
     * Obtiene una variable de entorno
     **/
    public static function get(?string $key, mixed $default = null): mixed
    {
        if (isset($_ENV[$key])) return $_ENV[$key];
        $real = getenv($key);
        return $real === false ? $default : $real;
    }

    /**
     * Carga todas las variables de entorno
     **/
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            throw new BotException('The .env file could not be found.');
        }


        $content = file_get_contents($file);
        if ($content === false) {
            throw new BotException('The .env file could not be read.');
        }

        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = ltrim(substr($line, 7));
            }
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if ($key === '') {
                continue;
            }

            // Quita las comillas que escribe el propio install command
            if (
                strlen($value) >= 2
                && ($value[0] === '"' || $value[0] === "'")
                && $value[strlen($value) - 1] === $value[0]
            ) {
                $value = substr($value, 1, -1);
            }

            if (!isset($_ENV[$key]) && getenv($key) === false) {
                self::set($key, $value);
            }
        }
    }
}
