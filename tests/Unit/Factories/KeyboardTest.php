<?php

use Mk4U\TGram\Core\Entities\ForceReply;
use Mk4U\TGram\Core\Entities\InlineKeyboardMarkup;
use Mk4U\TGram\Core\Entities\ReplyKeyboardMarkup;
use Mk4U\TGram\Core\Entities\ReplyKeyboardRemove;
use Mk4U\TGram\Core\Factories\Keyboard;
use Mk4U\TGram\Core\Factories\Keyboard\Inline;
use Mk4U\TGram\Core\Factories\Keyboard\InlineButton;
use Mk4U\TGram\Core\Factories\Keyboard\Reply;
use Mk4U\TGram\Core\Factories\Keyboard\ReplyButton;

describe('Keyboard', function () {
    test('inline returns inline instance', function () {
        expect(Keyboard::inline())->toBeInstanceOf(Inline::class);
    });

    test('reply returns reply instance', function () {
        expect(Keyboard::reply())->toBeInstanceOf(Reply::class);
    });

    test('remove returns reply keyboard remove', function () {
        $result = Keyboard::remove();

        expect($result)->toBeInstanceOf(ReplyKeyboardRemove::class)
            ->and($result->remove_keyboard)->toBeTrue();
    });

    test('force reply returns force reply', function () {
        $result = Keyboard::forceReply();

        expect($result)->toBeInstanceOf(ForceReply::class)
            ->and($result->force_reply)->toBeTrue();
    });

    test('force reply with placeholder', function () {
        $result = Keyboard::forceReply(false, 'Type here...');

        expect($result->input_field_placeholder)->toBe('Type here...');
    });

    test('inline build returns markup', function () {
        $keyboard = Keyboard::inline()
            ->row(
                InlineButton::make('Yes')->callback('yes'),
                InlineButton::make('No')->callback('no')
            )
            ->build();

        expect($keyboard)->toBeInstanceOf(InlineKeyboardMarkup::class)
            ->and($keyboard->inline_keyboard)->not->toBeNull()
            ->and($keyboard->inline_keyboard)->toBeArray();
    });

    test('inline multiple rows', function () {
        $keyboard = Keyboard::inline()
            ->row(InlineButton::make('Row1')->callback('r1'))
            ->row(InlineButton::make('Row2')->callback('r2'))
            ->build();

        expect($keyboard->inline_keyboard)->toHaveCount(2);
    });

    test('reply build returns markup', function () {
        $keyboard = Keyboard::reply()
            ->row(
                ReplyButton::make('Option 1'),
                ReplyButton::make('Option 2')
            )
            ->build();

        expect($keyboard)->toBeInstanceOf(ReplyKeyboardMarkup::class)
            ->and($keyboard->keyboard)->not->toBeNull();
    });

    test('reply with options', function () {
        $keyboard = Keyboard::reply()
            ->persistent()
            ->resize()
            ->oneTime()
            ->placeholder('Choose...')
            ->selective()
            ->build();

        expect($keyboard->is_persistent)->toBeTrue()
            ->and($keyboard->resize_keyboard)->toBeTrue()
            ->and($keyboard->one_time_keyboard)->toBeTrue()
            ->and($keyboard->input_field_placeholder)->toBe('Choose...')
            ->and($keyboard->selective)->toBeTrue();
    });
});
