<?php

use Mk4U\TGram\Config;

/*
|--------------------------------------------------------------------------
| Shared test helpers
|--------------------------------------------------------------------------
|
| Config is a singleton, so tests that need a fresh state must reset its
| static properties before calling Config::init() again.
|
*/

if (!function_exists('resetTgramConfig')) {
    function resetTgramConfig(array $cfg = []): void
    {
        $reflection = new ReflectionClass(Config::class);
        $reflection->setStaticPropertyValue('init', null);
        $reflection->setStaticPropertyValue('cfg', []);

        if ($cfg !== []) {
            Config::init($cfg);
        }
    }
}
