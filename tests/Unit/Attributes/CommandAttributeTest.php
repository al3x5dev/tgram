<?php

use Mk4U\TGram\Attributes\Command;

describe('CommandAttribute', function () {
    test('getName returns the command name', function () {
        $attr = new Command('/start');

        expect($attr->getName())->toBe('/start');
    });

    test('getName with a complex command', function () {
        $attr = new Command('/settings_admin');

        expect($attr->getName())->toBe('/settings_admin');
    });
});
