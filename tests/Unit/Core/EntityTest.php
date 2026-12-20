<?php

use Mk4U\TGram\Core\Entity;
use Mk4U\TGram\Exceptions\BotException;

/**
 * Anonymous entity fixture with a mapped child, a mapped list and a bad class.
 */
function entityFixtureClass(): string
{
    static $class = null;

    return $class ??= get_class(new class(['id' => 0]) extends Entity {
        protected function setEntities(): array
        {
            return [
                'child' => self::class,
                'children' => [self::class],
                'mapped_to_missing' => 'Nonexistent\\FakeClass',
            ];
        }
    });
}

describe('Entity', function () {
    test('basic property mapping', function () {
        $entity = new (entityFixtureClass())([
            'id' => 123,
            'name' => 'test',
            'active' => true,
        ]);

        expect($entity->id)->toBe(123)
            ->and($entity->name)->toBe('test')
            ->and($entity->active)->toBeTrue();
    });

    test('missing property returns null', function () {
        $entity = new (entityFixtureClass())(['id' => 1]);

        expect($entity->nonexistent)->toBeNull();
    });

    test('dynamic property set', function () {
        $entity = new (entityFixtureClass())(['id' => 1]);
        $entity->custom = 'value';

        expect($entity->custom)->toBe('value');
    });

    test('has property', function () {
        $entity = new (entityFixtureClass())(['id' => 1]);

        expect($entity->hasProperty('id'))->toBeTrue()
            ->and($entity->hasProperty('nonexistent'))->toBeFalse();
    });

    test('isset magic method', function () {
        $entity = new (entityFixtureClass())(['id' => 1]);

        expect(isset($entity->id))->toBeTrue()
            ->and(isset($entity->nonexistent))->toBeFalse();
    });

    test('get properties', function () {
        $entity = new (entityFixtureClass())([
            'id' => 1,
            'name' => 'test',
        ]);

        $props = $entity->getProperties();

        expect($props['id'])->toBe(1)
            ->and($props['name'])->toBe('test');
    });

    test('nested entity mapping', function () {
        $entity = new (entityFixtureClass())([
            'id' => 1,
            'child' => ['id' => 2, 'name' => 'nested'],
        ]);

        expect($entity->child)->toBeInstanceOf(entityFixtureClass())
            ->and($entity->child->id)->toBe(2)
            ->and($entity->child->name)->toBe('nested');
    });

    test('array entity mapping', function () {
        $entity = new (entityFixtureClass())([
            'id' => 1,
            'children' => [
                ['id' => 10],
                ['id' => 20],
            ],
        ]);

        expect($entity->children)->toHaveCount(2)
            ->and($entity->children[0])->toBeInstanceOf(entityFixtureClass())
            ->and($entity->children[0]->id)->toBe(10)
            ->and($entity->children[1]->id)->toBe(20);
    });

    test('JSON serialize', function () {
        $entity = new (entityFixtureClass())([
            'id' => 1,
            'name' => 'test',
        ]);

        $data = json_decode(json_encode($entity), true);

        expect($data['id'])->toBe(1)
            ->and($data['name'])->toBe('test');
    });

    test('to JSON', function () {
        $entity = new (entityFixtureClass())(['id' => 42]);

        expect($entity->toJson())->toBe('{"id":42}');
    });

    test('to string', function () {
        $entity = new (entityFixtureClass())(['id' => 42]);

        expect((string) $entity)->toBe('{"id":42}');
    });

    test('debug info', function () {
        $entity = new (entityFixtureClass())(['id' => 1, 'secret' => 'hidden']);

        $info = $entity->__debugInfo();

        expect($info['id'])->toBe(1)
            ->and($info['secret'])->toBe('hidden');
    });

    test('create entity throws on missing class', function () {
        expect(fn () => new (entityFixtureClass())([
            'mapped_to_missing' => ['data' => true],
        ]))->toThrow(BotException::class, 'not found');
    });
});
