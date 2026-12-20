<?php

use Mk4U\TGram\Attributes\Callback;

describe('CallbackAttribute', function () {
    test('getName returns the action name', function () {
        $attr = new Callback('confirm');

        expect($attr->getName())->toBe('confirm');
    });

    test('getName with a complex action', function () {
        $attr = new Callback('user:ban:123');

        expect($attr->getName())->toBe('user:ban:123');
    });
});
