<?php

use Mk4U\TGram\Core\Entities\CallbackQuery;
use Mk4U\TGram\Core\Entities\MaybeInaccessibleMessage;
use Mk4U\TGram\Core\Entities\Message;
use Mk4U\TGram\Core\Entities\User;

describe('CallbackQuery', function () {
    test('basic properties', function () {
        $cb = new CallbackQuery([
            'id' => 'cb123',
            'from' => [
                'id' => 1,
                'is_bot' => false,
                'first_name' => 'Alice',
            ],
            'data' => 'button_click',
            'chat_instance' => 'instance1',
        ]);

        expect($cb->id)->toBe('cb123')
            ->and($cb->data)->toBe('button_click')
            ->and($cb->chat_instance)->toBe('instance1');
    });

    test('from is hydrated as user', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => [
                'id' => 42,
                'is_bot' => false,
                'first_name' => 'Bob',
                'username' => 'bob',
            ],
        ]);

        expect($cb->from)->toBeInstanceOf(User::class)
            ->and($cb->from->id)->toBe(42)
            ->and($cb->from->first_name)->toBe('Bob')
            ->and($cb->from->username)->toBe('bob');
    });

    test('message is hydrated as maybe inaccessible message', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'message' => [
                'message_id' => 100,
                'date' => 1700000000,
                'text' => 'Original message',
                'from' => ['id' => 1, 'first_name' => 'A'],
                'chat' => ['id' => 1, 'type' => 'private'],
            ],
        ]);

        expect($cb->message)->toBeInstanceOf(MaybeInaccessibleMessage::class);

        $resolved = $cb->message->resolve();

        expect($resolved)->toBeInstanceOf(Message::class)
            ->and($resolved->message_id)->toBe(100)
            ->and($resolved->text)->toBe('Original message');
    });

    test('inline message id', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'inline_message_id' => 'inline_123',
        ]);

        expect($cb->inline_message_id)->toBe('inline_123');
    });

    test('game short name', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'game_short_name' => 'chess',
        ]);

        expect($cb->game_short_name)->toBe('chess');
    });

    test('optional properties are null', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
        ]);

        expect($cb->data)->toBeNull()
            ->and($cb->inline_message_id)->toBeNull()
            ->and($cb->chat_instance)->toBeNull()
            ->and($cb->game_short_name)->toBeNull()
            ->and($cb->message)->toBeNull();
    });

    test('json serialize', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'data' => 'test_data',
        ]);

        $data = json_decode(json_encode($cb), true);

        expect($data['id'])->toBe('cb1')
            ->and($data['data'])->toBe('test_data')
            ->and($data['from']['first_name'])->toBe('A');
    });

    test('has property', function () {
        $cb = new CallbackQuery([
            'id' => 'cb1',
            'from' => ['id' => 1, 'first_name' => 'A'],
        ]);

        expect($cb->hasProperty('id'))->toBeTrue()
            ->and($cb->hasProperty('from'))->toBeTrue()
            ->and($cb->hasProperty('nonexistent'))->toBeFalse();
    });
});
