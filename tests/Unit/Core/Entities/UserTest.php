<?php

use Mk4U\TGram\Core\Entities\User;

describe('User', function () {
    test('basic properties', function () {
        $user = new User([
            'id' => 123456,
            'is_bot' => false,
            'first_name' => 'Alice',
        ]);

        expect($user->id)->toBe(123456)
            ->and($user->is_bot)->toBeFalse()
            ->and($user->first_name)->toBe('Alice');
    });

    test('optional string properties', function () {
        $user = new User([
            'id' => 1,
            'first_name' => 'Bob',
            'last_name' => 'Smith',
            'username' => 'bobsmith',
            'language_code' => 'en',
        ]);

        expect($user->last_name)->toBe('Smith')
            ->and($user->username)->toBe('bobsmith')
            ->and($user->language_code)->toBe('en');
    });

    test('boolean properties', function () {
        $user = new User([
            'id' => 1,
            'first_name' => 'Premium',
            'is_premium' => true,
            'added_to_attachment_menu' => true,
            'can_join_groups' => true,
            'can_read_all_group_messages' => false,
            'supports_guest_queries' => true,
            'supports_inline_queries' => true,
            'can_connect_to_business' => false,
            'has_main_web_app' => false,
        ]);

        expect($user->is_premium)->toBeTrue()
            ->and($user->added_to_attachment_menu)->toBeTrue()
            ->and($user->can_join_groups)->toBeTrue()
            ->and($user->can_read_all_group_messages)->toBeFalse()
            ->and($user->supports_guest_queries)->toBeTrue()
            ->and($user->supports_inline_queries)->toBeTrue()
            ->and($user->can_connect_to_business)->toBeFalse()
            ->and($user->has_main_web_app)->toBeFalse();
    });

    test('missing optional properties are null', function () {
        $user = new User(['id' => 1, 'first_name' => 'Minimal']);

        expect($user->last_name)->toBeNull()
            ->and($user->username)->toBeNull()
            ->and($user->language_code)->toBeNull()
            ->and($user->is_premium)->toBeNull();
    });

    test('json serialize', function () {
        $user = new User([
            'id' => 42,
            'is_bot' => false,
            'first_name' => 'Test',
        ]);

        $data = json_decode(json_encode($user), true);

        expect($data['id'])->toBe(42)
            ->and($data['first_name'])->toBe('Test');
    });

    test('has property', function () {
        $user = new User(['id' => 1, 'first_name' => 'X']);

        expect($user->hasProperty('id'))->toBeTrue()
            ->and($user->hasProperty('first_name'))->toBeTrue()
            ->and($user->hasProperty('nonexistent'))->toBeFalse();
    });

    test('bot user', function () {
        $user = new User([
            'id' => 999,
            'is_bot' => true,
            'first_name' => 'MyBot',
            'can_join_groups' => false,
            'can_read_all_group_messages' => true,
        ]);

        expect($user->is_bot)->toBeTrue()
            ->and($user->first_name)->toBe('MyBot')
            ->and($user->can_join_groups)->toBeFalse()
            ->and($user->can_read_all_group_messages)->toBeTrue();
    });

    test('additional boolean properties', function () {
        $user = new User([
            'id' => 1,
            'first_name' => 'Test',
            'has_topics_enabled' => true,
            'allows_users_to_create_topics' => true,
            'can_manage_bots' => false,
            'supports_join_request_queries' => true,
        ]);

        expect($user->has_topics_enabled)->toBeTrue()
            ->and($user->allows_users_to_create_topics)->toBeTrue()
            ->and($user->can_manage_bots)->toBeFalse()
            ->and($user->supports_join_request_queries)->toBeTrue();
    });
});
