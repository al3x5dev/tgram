<?php

use Mk4U\TGram\Core\Entities\InlineQuery;
use Mk4U\TGram\Core\Entities\Location;
use Mk4U\TGram\Core\Entities\User;

describe('InlineQuery', function () {
    test('basic properties', function () {
        $iq = new InlineQuery([
            'id' => 'iq123',
            'from' => [
                'id' => 1,
                'is_bot' => false,
                'first_name' => 'Alice',
            ],
            'query' => 'pizza near me',
            'offset' => '',
        ]);

        expect($iq->id)->toBe('iq123')
            ->and($iq->query)->toBe('pizza near me')
            ->and($iq->offset)->toBe('');
    });

    test('from is hydrated as user', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => [
                'id' => 42,
                'is_bot' => false,
                'first_name' => 'Bob',
                'username' => 'bob',
            ],
            'query' => 'test',
            'offset' => '0',
        ]);

        expect($iq->from)->toBeInstanceOf(User::class)
            ->and($iq->from->id)->toBe(42)
            ->and($iq->from->first_name)->toBe('Bob');
    });

    test('location is hydrated', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'query' => 'nearby',
            'offset' => '',
            'location' => [
                'latitude' => 40.7128,
                'longitude' => -74.0060,
            ],
        ]);

        expect($iq->location)->toBeInstanceOf(Location::class)
            ->and(abs(40.7128 - $iq->location->latitude))->toBeLessThan(0.0001)
            ->and(abs(-74.0060 - $iq->location->longitude))->toBeLessThan(0.0001);
    });

    test('chat type', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'query' => 'test',
            'offset' => '',
            'chat_type' => 'group',
        ]);

        expect($iq->chat_type)->toBe('group');
    });

    test('optional properties are null', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'query' => '',
            'offset' => '',
        ]);

        expect($iq->location)->toBeNull()
            ->and($iq->chat_type)->toBeNull();
    });

    test('json serialize', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'query' => 'test query',
            'offset' => '0',
        ]);

        $data = json_decode(json_encode($iq), true);

        expect($data['id'])->toBe('iq1')
            ->and($data['query'])->toBe('test query');
    });

    test('has property', function () {
        $iq = new InlineQuery([
            'id' => 'iq1',
            'from' => ['id' => 1, 'first_name' => 'A'],
            'query' => '',
            'offset' => '',
        ]);

        expect($iq->hasProperty('id'))->toBeTrue()
            ->and($iq->hasProperty('from'))->toBeTrue()
            ->and($iq->hasProperty('query'))->toBeTrue()
            ->and($iq->hasProperty('nonexistent'))->toBeFalse();
    });
});
