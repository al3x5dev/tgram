<?php

use Mk4U\TGram\Core\Entities\InlineKeyboardButton;
use Mk4U\TGram\Core\Factories\Keyboard\InlineButton;

describe('InlineButton', function () {
    test('make creates instance', function () {
        $button = InlineButton::make('Click me');

        expect($button)->toBeInstanceOf(InlineButton::class);
    });

    test('build with URL', function () {
        $button = InlineButton::make('Visit')
            ->url('https://example.com')
            ->build();

        expect($button)->toBeInstanceOf(InlineKeyboardButton::class)
            ->and($button->text)->toBe('Visit')
            ->and($button->url)->toBe('https://example.com');
    });

    test('build with callback', function () {
        $button = InlineButton::make('Confirm')
            ->callback('confirm_action')
            ->build();

        expect($button->text)->toBe('Confirm')
            ->and($button->callback_data)->toBe('confirm_action');
    });

    test('build with pay', function () {
        $button = InlineButton::make('Pay')
            ->pay()
            ->build();

        expect($button->pay)->toBeTrue();
    });

    test('disabled', function () {
        $button = InlineButton::make('Disabled')
            ->disabled()
            ->build();

        expect($button->disabled)->toBeInstanceOf(\Mk4U\TGram\Core\Entities\DisabledButton::class);
    });

    test('build minimal', function () {
        $button = InlineButton::make('Simple')
            ->build();

        expect($button->text)->toBe('Simple')
            ->and($button->url ?? null)->toBeNull()
            ->and($button->callback_data ?? null)->toBeNull();
    });

    test('fluent interface', function () {
        $button = InlineButton::make('Test');

        $result = $button->url('https://test.com');

        expect($result)->toBe($button);
    });
});
