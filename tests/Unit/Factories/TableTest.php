<?php

use Mk4U\TGram\Core\Entities\InputRichBlock;
use Mk4U\TGram\Core\Entities\InputRichBlockTable;
use Mk4U\TGram\Core\Entities\RichBlockTableCell;
use Mk4U\TGram\Core\Factories\Rich\Block;

describe('Table', function () {
    test('build returns table', function () {
        $table = Block::table()->build();

        expect($table)->toBeInstanceOf(InputRichBlockTable::class)
            ->and($table->type)->toBe(InputRichBlock::TYPE_TABLE);
    });

    test('header cells', function () {
        $table = Block::table()
            ->header(['Name', 'Age', 'City'])
            ->build();

        expect($table->cells)->toBeArray()
            ->and($table->cells)->toHaveCount(1)
            ->and($table->cells[0])->toHaveCount(3)
            ->and($table->cells[0][0])->toBeInstanceOf(RichBlockTableCell::class)
            ->and($table->cells[0][0]->is_header)->toBeTrue();
    });

    test('body rows', function () {
        $table = Block::table()
            ->header(['Name', 'Age'])
            ->body([
                ['Alice', '30'],
                ['Bob', '25'],
            ])
            ->build();

        expect($table->cells)->toHaveCount(3)
            ->and($table->cells[1])->toHaveCount(2)
            ->and($table->cells[1][0]->text)->toBe('Alice')
            ->and($table->cells[1][1]->text)->toBe('30')
            ->and($table->cells[2][0]->text)->toBe('Bob')
            ->and($table->cells[2][1]->text)->toBe('25');
    });

    test('body cells are not headers', function () {
        $table = Block::table()
            ->body([['Cell']])
            ->build();

        expect($table->cells[0][0]->is_header)->toBeFalse();
    });

    test('footer cells', function () {
        $table = Block::table()
            ->header(['A', 'B'])
            ->body([['1', '2']])
            ->footer(['Total', '3'])
            ->build();

        expect($table->cells)->toHaveCount(3)
            ->and($table->cells[2][0]->text)->toBe('Total')
            ->and($table->cells[2][1]->text)->toBe('3');
    });

    test('bordered option', function () {
        $table = Block::table()->bordered()->build();

        expect($table->is_bordered)->toBeTrue();
    });

    test('striped option', function () {
        $table = Block::table()->striped()->build();

        expect($table->is_striped)->toBeTrue();
    });

    test('bordered disable', function () {
        $table = Block::table()->bordered(true)->bordered(false)->build();

        expect($table->is_bordered)->toBeFalse();
    });

    test('caption', function () {
        $table = Block::table()
            ->caption('Table caption')
            ->build();

        expect($table->caption)->toBe('Table caption');
    });

    test('full table', function () {
        $table = Block::table()
            ->header(['Product', 'Price', 'Stock'])
            ->body([
                ['Widget', '$10', '100'],
                ['Gadget', '$25', '50'],
            ])
            ->footer(['Total', '$35', '150'])
            ->bordered()
            ->striped()
            ->caption('Product inventory')
            ->build();

        expect($table)->toBeInstanceOf(InputRichBlockTable::class)
            ->and($table->cells)->toHaveCount(4)
            ->and($table->is_bordered)->toBeTrue()
            ->and($table->is_striped)->toBeTrue()
            ->and($table->caption)->toBe('Product inventory');
    });

    test('fluent interface', function () {
        $result = Block::table()
            ->header(['A'])
            ->body([['1']])
            ->footer(['F'])
            ->bordered()
            ->striped()
            ->caption('Caption');

        expect($result)->toBeInstanceOf(\Mk4U\TGram\Core\Factories\Rich\Table::class);
    });

    test('cell with RichBlockTableCell pass through', function () {
        $cell = new RichBlockTableCell([
            'text' => 'Custom cell',
            'is_header' => false,
            'colspan' => 2,
        ]);

        $table = Block::table()
            ->body([[$cell]])
            ->build();

        expect($table->cells[0][0]->text)->toBe('Custom cell')
            ->and($table->cells[0][0]->colspan)->toBe(2);
    });

    test('cell with array format', function () {
        $table = Block::table()
            ->body([[
                ['text' => 'Array cell', 'is_header' => false, 'align' => 'center'],
            ]])
            ->build();

        expect($table->cells[0][0]->text)->toBe('Array cell');
    });

    test('empty table', function () {
        $table = Block::table()->build();

        expect($table)->toBeInstanceOf(InputRichBlockTable::class)
            ->and($table->cells)->toBeEmpty()
            ->and($table->is_bordered)->toBeNull()
            ->and($table->is_striped)->toBeNull();
    });
});
