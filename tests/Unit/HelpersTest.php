<?php

use Mk4U\TGram\Config;
use Mk4U\TGram\Exceptions\BotException;

beforeEach(function () {
    resetTgramConfig();
});

describe('Helpers', function () {
    test('classValidator passes for a valid class', function () {
        classValidator(
            \Mk4U\TGram\Core\Entities\User::class,
            \Mk4U\TGram\Core\Entity::class,
            'Entity'
        );
    });

    test('classValidator throws for a nonexistent class', function () {
        expect(fn () => classValidator('Nonexistent\\Class', \Mk4U\TGram\Core\Entity::class))
            ->toThrow(\RuntimeException::class, 'not found');
    });

    test('classValidator throws for a wrong parent', function () {
        expect(fn () => classValidator(
            \Mk4U\TGram\Core\Entities\User::class,
            \stdClass::class,
            'Test'
        ))->toThrow(\RuntimeException::class, 'must extend');
    });

    test('base returns the abs_path', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/my/project',
        ]);

        expect(base())->toBe('/my/project');
    });

    test('base appends a path', function () {
        Config::init([
            'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
            'abs_path' => '/my/project',
        ]);

        expect(base('storage/logs'))->toContain('storage/logs');
    });

    test('writeContentToFile creates a file', function () {
        $tmpFile = sys_get_temp_dir() . '/tgram_test_write_' . uniqid() . '.txt';

        writeContentToFile($tmpFile, 'hello');

        expect(file_exists($tmpFile))->toBeTrue()
            ->and(file_get_contents($tmpFile))->toBe('hello');
        @unlink($tmpFile);
    });

    test('writeContentToFile throws for an invalid directory', function () {
        expect(fn () => writeContentToFile('/nonexistent/dir/file.txt', 'content'))
            ->toThrow(\ErrorException::class);
    });
});
