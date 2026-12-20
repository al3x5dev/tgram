<?php

use Mk4U\TGram\Core\Entities\Chat;

describe('Chat', function () {
    test('private chat', function () {
        $chat = new Chat([
            'id' => 123456,
            'type' => 'private',
        ]);

        expect($chat->id)->toBe(123456)
            ->and($chat->type)->toBe('private');
    });

    test('group chat', function () {
        $chat = new Chat([
            'id' => -100123456,
            'type' => 'group',
            'title' => 'My Group',
        ]);

        expect($chat->id)->toBe(-100123456)
            ->and($chat->type)->toBe('group')
            ->and($chat->title)->toBe('My Group');
    });

    test('supergroup chat', function () {
        $chat = new Chat([
            'id' => -100999,
            'type' => 'supergroup',
            'title' => 'Supergroup',
            'username' => 'mygroup',
            'is_forum' => true,
        ]);

        expect($chat->type)->toBe('supergroup')
            ->and($chat->username)->toBe('mygroup')
            ->and($chat->is_forum)->toBeTrue();
    });

    test('channel chat', function () {
        $chat = new Chat([
            'id' => -100111,
            'type' => 'channel',
            'title' => 'My Channel',
        ]);

        expect($chat->type)->toBe('channel')
            ->and($chat->title)->toBe('My Channel');
    });

    test('optional properties are null', function () {
        $chat = new Chat(['id' => 1, 'type' => 'private']);

        expect($chat->title)->toBeNull()
            ->and($chat->username)->toBeNull()
            ->and($chat->first_name)->toBeNull()
            ->and($chat->last_name)->toBeNull()
            ->and($chat->is_forum)->toBeNull()
            ->and($chat->is_direct_messages)->toBeNull();
    });

    test('name properties', function () {
        $chat = new Chat([
            'id' => 1,
            'type' => 'private',
            'first_name' => 'Alice',
            'last_name' => 'Smith',
        ]);

        expect($chat->first_name)->toBe('Alice')
            ->and($chat->last_name)->toBe('Smith');
    });

    test('is direct messages', function () {
        $chat = new Chat([
            'id' => 1,
            'type' => 'private',
            'is_direct_messages' => true,
        ]);

        expect($chat->is_direct_messages)->toBeTrue();
    });

    test('json serialize', function () {
        $chat = new Chat([
            'id' => -100123,
            'type' => 'supergroup',
            'title' => 'Test Group',
        ]);

        $data = json_decode(json_encode($chat), true);

        expect($data['id'])->toBe(-100123)
            ->and($data['type'])->toBe('supergroup')
            ->and($data['title'])->toBe('Test Group');
    });

    test('has property', function () {
        $chat = new Chat(['id' => 1, 'type' => 'private']);

        expect($chat->hasProperty('id'))->toBeTrue()
            ->and($chat->hasProperty('type'))->toBeTrue()
            ->and($chat->hasProperty('nonexistent'))->toBeFalse();
    });
});
