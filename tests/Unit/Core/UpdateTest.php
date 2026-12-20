<?php

use Mk4U\TGram\Core\Entities\Update;

beforeEach(function () {
    resetTgramConfig([
        'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
        'abs_path' => '/tmp',
    ]);
});

describe('Update', function () {
    test('type returns message', function () {
        $update = new Update([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 123, 'is_bot' => false, 'first_name' => 'Test'],
                'chat' => ['id' => 123, 'type' => 'private'],
                'date' => time(),
                'text' => '/start',
            ],
        ]);

        expect($update->type())->toBe('message');
    });

    test('type returns callback query', function () {
        $update = new Update([
            'update_id' => 1,
            'callback_query' => [
                'id' => 'cb1',
                'from' => ['id' => 123, 'is_bot' => false, 'first_name' => 'Test'],
                'message' => [
                    'message_id' => 1,
                    'from' => ['id' => 456, 'is_bot' => true, 'first_name' => 'Bot'],
                    'chat' => ['id' => 123, 'type' => 'private'],
                    'date' => time(),
                    'text' => 'test',
                ],
                'data' => 'action',
            ],
        ]);

        expect($update->type())->toBe('callback_query');
    });

    test('type returns null for unknown', function () {
        $update = new Update([
            'update_id' => 1,
        ]);

        expect($update->type())->toBeNull();
    });

    test('from id returns user id', function () {
        $update = new Update([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 123, 'is_bot' => false, 'first_name' => 'Test'],
                'chat' => ['id' => 123, 'type' => 'private'],
                'date' => time(),
                'text' => 'hello',
            ],
        ]);

        expect($update->fromId())->toBe(123);
    });

    test('from id returns null for unknown type', function () {
        $update = new Update(['update_id' => 1]);

        expect($update->fromId())->toBeNull();
    });

    test('chat id returns chat id', function () {
        $update = new Update([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 123, 'is_bot' => false, 'first_name' => 'Test'],
                'chat' => ['id' => 456, 'type' => 'group'],
                'date' => time(),
                'text' => 'hello',
            ],
        ]);

        expect($update->chatId())->toBe(456);
    });

    test('chat id returns null for unknown type', function () {
        $update = new Update(['update_id' => 1]);

        expect($update->chatId())->toBeNull();
    });
});
