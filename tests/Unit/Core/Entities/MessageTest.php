<?php

use Mk4U\TGram\Core\Entities\Chat;
use Mk4U\TGram\Core\Entities\MaybeInaccessibleMessage;
use Mk4U\TGram\Core\Entities\Message;
use Mk4U\TGram\Core\Entities\MessageEntity;
use Mk4U\TGram\Core\Entities\PhotoSize;
use Mk4U\TGram\Core\Entities\User;

/**
 * Shared minimal message fixture used across the Message tests.
 */
function messageTestMinimalData(): array
{
    return [
        'message_id' => 100,
        'date' => 1700000000,
        'text' => 'Hello world',
        'from' => [
            'id' => 1,
            'is_bot' => false,
            'first_name' => 'Alice',
        ],
        'chat' => [
            'id' => 1,
            'type' => 'private',
        ],
    ];
}

describe('Message', function () {
    test('minimal message', function () {
        $msg = new Message(messageTestMinimalData());

        expect($msg->message_id)->toBe(100)
            ->and($msg->date)->toBe(1700000000)
            ->and($msg->text)->toBe('Hello world');
    });

    test('from is hydrated as user', function () {
        $msg = new Message(messageTestMinimalData());

        expect($msg->from)->toBeInstanceOf(User::class)
            ->and($msg->from->id)->toBe(1)
            ->and($msg->from->first_name)->toBe('Alice');
    });

    test('chat is hydrated as chat', function () {
        $msg = new Message(messageTestMinimalData());

        expect($msg->chat)->toBeInstanceOf(Chat::class)
            ->and($msg->chat->id)->toBe(1)
            ->and($msg->chat->type)->toBe('private');
    });

    test('is command with bot command', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'text' => '/start',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'entities' => [
                ['type' => 'bot_command', 'offset' => 0, 'length' => 6],
            ],
        ]);

        expect($msg->isCommand())->toBeTrue();
    });

    test('is command without entities', function () {
        $msg = new Message(messageTestMinimalData());

        expect($msg->isCommand())->toBeFalse();
    });

    test('is command with non command entity', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'text' => 'Hello @bot',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'entities' => [
                ['type' => 'mention', 'offset' => 6, 'length' => 4],
            ],
        ]);

        expect($msg->isCommand())->toBeFalse();
    });

    test('entities are hydrated as message entity array', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'text' => '/start',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'entities' => [
                ['type' => 'bot_command', 'offset' => 0, 'length' => 6],
            ],
        ]);

        expect($msg->entities)->toBeArray()
            ->and($msg->entities)->toHaveCount(1)
            ->and($msg->entities[0])->toBeInstanceOf(MessageEntity::class)
            ->and($msg->entities[0]->type)->toBe('bot_command');
    });

    test('photo array hydrated as photo size array', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'photo' => [
                ['file_id' => 'small', 'file_unique_id' => 's', 'width' => 90, 'height' => 90, 'file_size' => 100],
                ['file_id' => 'large', 'file_unique_id' => 'l', 'width' => 800, 'height' => 600, 'file_size' => 50000],
            ],
        ]);

        expect($msg->photo)->toBeArray()
            ->and($msg->photo)->toHaveCount(2)
            ->and($msg->photo[0])->toBeInstanceOf(PhotoSize::class)
            ->and($msg->photo[0]->file_id)->toBe('small')
            ->and($msg->photo[1]->width)->toBe(800);
    });

    test('optional scalar properties', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'message_thread_id' => 42,
            'edit_date' => 1700001000,
            'media_group_id' => 'media123',
            'author_signature' => 'Admin',
            'caption' => 'Photo caption',
            'is_topic_message' => true,
            'has_protected_content' => true,
            'is_from_offline' => false,
            'sender_boost_count' => 5,
        ]);

        expect($msg->message_thread_id)->toBe(42)
            ->and($msg->edit_date)->toBe(1700001000)
            ->and($msg->media_group_id)->toBe('media123')
            ->and($msg->author_signature)->toBe('Admin')
            ->and($msg->caption)->toBe('Photo caption')
            ->and($msg->is_topic_message)->toBeTrue()
            ->and($msg->has_protected_content)->toBeTrue()
            ->and($msg->is_from_offline)->toBeFalse()
            ->and($msg->sender_boost_count)->toBe(5);
    });

    test('reply to message is hydrated', function () {
        $msg = new Message([
            'message_id' => 2,
            'date' => 1700000000,
            'text' => 'Reply',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'reply_to_message' => [
                'message_id' => 1,
                'date' => 1700000000,
                'text' => 'Original',
                'from' => ['id' => 2, 'first_name' => 'B'],
                'chat' => ['id' => 1, 'type' => 'private'],
            ],
        ]);

        expect($msg->reply_to_message)->toBeInstanceOf(Message::class)
            ->and($msg->reply_to_message->message_id)->toBe(1)
            ->and($msg->reply_to_message->text)->toBe('Original');
    });

    test('sender chat is hydrated', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'text' => 'Channel post',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => -100123, 'type' => 'channel'],
            'sender_chat' => ['id' => -100123, 'type' => 'channel', 'title' => 'My Channel'],
        ]);

        expect($msg->sender_chat)->toBeInstanceOf(Chat::class)
            ->and($msg->sender_chat->title)->toBe('My Channel');
    });

    test('new chat members are hydrated', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'new_chat_members' => [
                ['id' => 10, 'first_name' => 'New1', 'is_bot' => false],
                ['id' => 20, 'first_name' => 'New2', 'is_bot' => true],
            ],
        ]);

        expect($msg->new_chat_members)->toBeArray()
            ->and($msg->new_chat_members)->toHaveCount(2)
            ->and($msg->new_chat_members[0])->toBeInstanceOf(User::class)
            ->and($msg->new_chat_members[0]->first_name)->toBe('New1')
            ->and($msg->new_chat_members[1]->is_bot)->toBeTrue();
    });

    test('maybe inaccessible message resolve', function () {
        $minMsg = new MaybeInaccessibleMessage([
            'from' => ['id' => 1, 'first_name' => 'A'],
            'message_id' => 1,
            'date' => 1700000000,
        ]);

        $resolved = $minMsg->resolve();

        expect($resolved)->toBeInstanceOf(Message::class);
    });

    test('maybe inaccessible message create with from', function () {
        $resolved = MaybeInaccessibleMessage::create([
            'from' => ['id' => 1, 'first_name' => 'A'],
            'message_id' => 1,
            'date' => 1700000000,
        ]);

        expect($resolved)->toBeInstanceOf(Message::class);
    });

    test('maybe inaccessible message create without from', function () {
        $resolved = MaybeInaccessibleMessage::create([
            'message_id' => 1,
            'date' => 1700000000,
        ]);

        expect($resolved)->toBeInstanceOf(MaybeInaccessibleMessage::class)
            ->and($resolved)->not->toBeInstanceOf(Message::class);
    });

    test('caption entities are hydrated', function () {
        $msg = new Message([
            'message_id' => 1,
            'date' => 1700000000,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'caption' => 'Check /help',
            'caption_entities' => [
                ['type' => 'bot_command', 'offset' => 6, 'length' => 5],
            ],
        ]);

        expect($msg->caption_entities)->toBeArray()
            ->and($msg->caption_entities)->toHaveCount(1)
            ->and($msg->caption_entities[0])->toBeInstanceOf(MessageEntity::class)
            ->and($msg->caption_entities[0]->type)->toBe('bot_command');
    });

    test('json serialize', function () {
        $msg = new Message(messageTestMinimalData());

        $data = json_decode(json_encode($msg), true);

        expect($data['message_id'])->toBe(100)
            ->and($data['text'])->toBe('Hello world')
            ->and($data['from']['first_name'])->toBe('Alice');
    });

    test('missing optional properties are null', function () {
        $msg = new Message(messageTestMinimalData());

        expect($msg->message_thread_id)->toBeNull()
            ->and($msg->edit_date)->toBeNull()
            ->and($msg->media_group_id)->toBeNull()
            ->and($msg->sticker)->toBeNull()
            ->and($msg->photo)->toBeNull()
            ->and($msg->reply_to_message)->toBeNull();
    });
});
