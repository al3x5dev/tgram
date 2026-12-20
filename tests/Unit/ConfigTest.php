<?php

use Mk4U\TGram\Config;
use Mk4U\TGram\Exceptions\BotException;

beforeEach(function () {
    resetTgramConfig();
});

describe('Config', function () {
    test('init with valid config', function () {
        $result = Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect($result)->toBeInstanceOf(Config::class);
    });

    test('init returns same instance', function () {
        $config = Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        $result = Config::init([
            'token' => 'should-not-matter',
            'abs_path' => '/other',
        ]);

        expect($result)->toBe($config);
    });

    test('init throws on missing token', function () {
        expect(fn () => Config::init(['abs_path' => '/tmp']))
            ->toThrow(BotException::class, 'Token not defined!');
    });

    test('init throws on invalid token', function () {
        expect(fn () => Config::init([
            'token' => 'not-a-valid-token',
            'abs_path' => '/tmp',
        ]))->toThrow(BotException::class, 'Invalid Token!');
    });

    test('get returns value', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
            'parse_mode' => 'MarkdownV2',
        ]);

        expect(Config::get('parse_mode'))->toBe('MarkdownV2');
    });

    test('get returns default for missing', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::get('nonexistent', 'fallback'))->toBe('fallback');
    });

    test('get returns null for missing without default', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::get('nonexistent'))->toBeNull();
    });

    test('has returns true for existing key', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::has('token'))->toBeTrue();
    });

    test('has returns false for missing key', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::has('nonexistent'))->toBeFalse();
    });

    test('set updates existing key', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
            'parse_mode' => 'HTML',
        ]);

        Config::set('parse_mode', 'MarkdownV2');

        expect(Config::get('parse_mode'))->toBe('MarkdownV2');
    });

    test('set throws on missing key', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(fn () => Config::set('nonexistent', 'value'))
            ->toThrow(BotException::class, 'Parameter not found: nonexistent');
    });

    test('default parse mode is HTML', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::get('parse_mode'))->toBe('HTML');
    });

    test('default debug is false', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::get('debug'))->toBeFalse();
    });

    test('secret token returns MD5 hash', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'secret' => 'MiSecreto123',
            'abs_path' => '/tmp',
        ]);

        expect(Config::secretToken())->toBe(md5('MiSecreto123'));
    });

    test('secret token returns null when not configured', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/tmp',
        ]);

        expect(Config::secretToken())->toBeNull();
    });

    test('secret token returns null for empty secret', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'secret' => '',
            'abs_path' => '/tmp',
        ]);

        expect(Config::secretToken())->toBeNull();
    });
});
