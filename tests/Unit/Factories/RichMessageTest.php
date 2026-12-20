<?php

use Mk4U\TGram\Core\Entities\InputRichMessage;
use Mk4U\TGram\Core\Factories\Rich;
use Mk4U\TGram\Core\Factories\RichMessage;

describe('RichMessage', function () {
    test('make returns self', function () {
        $msg = RichMessage::make();

        expect($msg)->toBeInstanceOf(RichMessage::class);
    });

    test('build returns input rich message', function () {
        $msg = RichMessage::make()->build();

        expect($msg)->toBeInstanceOf(InputRichMessage::class);
    });

    test('block adds block', function () {
        $msg = RichMessage::make()
            ->block(Rich\Block::paragraph('Hello'))
            ->build();

        expect($msg->blocks)->not->toBeNull()
            ->and($msg->blocks)->toBeArray()
            ->and($msg->blocks)->toHaveCount(1);
    });

    test('multiple blocks', function () {
        $msg = RichMessage::make()
            ->block(Rich\Block::paragraph('First'))
            ->block(Rich\Block::heading('Second', 2))
            ->block(Rich\Block::divider())
            ->build();

        expect($msg->blocks)->toHaveCount(3);
    });

    test('HTML option', function () {
        $msg = RichMessage::make()
            ->html('<b>Bold</b>')
            ->build();

        expect($msg->html)->toBe('<b>Bold</b>');
    });

    test('markdown option', function () {
        $msg = RichMessage::make()
            ->markdown('**Bold**')
            ->build();

        expect($msg->markdown)->toBe('**Bold**');
    });

    test('RTL option', function () {
        $msg = RichMessage::make()
            ->rtl()
            ->build();

        expect($msg->is_rtl)->toBeTrue();
    });

    test('RTL disable', function () {
        $msg = RichMessage::make()
            ->rtl(true)
            ->rtl(false)
            ->build();

        expect($msg->is_rtl)->toBeFalse();
    });

    test('fluent interface', function () {
        $result = RichMessage::make()
            ->block(Rich\Block::paragraph('test'))
            ->html('<p>test</p>')
            ->markdown('test')
            ->rtl();

        expect($result)->toBeInstanceOf(RichMessage::class);
    });

    test('combined options', function () {
        $msg = RichMessage::make()
            ->block(Rich\Block::paragraph('Hello'))
            ->block(Rich\Block::heading('Title'))
            ->html('<b>Hello</b>')
            ->markdown('**Hello**')
            ->rtl()
            ->build();

        expect($msg->blocks)->toHaveCount(2)
            ->and($msg->html)->toBe('<b>Hello</b>')
            ->and($msg->markdown)->toBe('**Hello**')
            ->and($msg->is_rtl)->toBeTrue();
    });

    test('empty build', function () {
        $msg = RichMessage::make()->build();

        expect($msg)->toBeInstanceOf(InputRichMessage::class)
            ->and($msg->blocks)->toBeNull()
            ->and($msg->html)->toBeNull()
            ->and($msg->markdown)->toBeNull();
    });

    test('button make', function () {
        $btn = Rich\Button::make('Click me')->build();

        expect($btn)->toBeInstanceOf(\Mk4U\TGram\Core\Entities\RichMessageButton::class)
            ->and($btn->text)->toBe('Click me');
    });

    test('button URL', function () {
        $btn = Rich\Button::make('Visit')
            ->url('https://example.com')
            ->build();

        expect($btn->url)->toBe('https://example.com');
    });

    test('button callback', function () {
        $btn = Rich\Button::make('Action')
            ->callback('do_something')
            ->build();

        expect($btn->callback_data)->toBe('do_something');
    });

    test('button style', function () {
        $btn = Rich\Button::make('Styled')
            ->style('primary')
            ->build();

        expect($btn->style)->toBe('primary');
    });

    test('button disabled', function () {
        $btn = Rich\Button::make('Disabled')
            ->disabled()
            ->build();

        expect($btn->disabled)->toBeInstanceOf(\Mk4U\TGram\Core\Entities\DisabledButton::class);
    });

    test('button fluent chain', function () {
        $btn = Rich\Button::make('Chained')
            ->style('secondary')
            ->url('https://example.com');

        expect($btn)->toBeInstanceOf(Rich\Button::class);
    });

    test('button with buttons block', function () {
        $buttons = [
            Rich\Button::make('OK')->callback('confirm')->build(),
            Rich\Button::make('Cancel')->callback('cancel')->build(),
        ];
        $block = Rich\Block::buttons($buttons);

        expect($block->buttons)->toHaveCount(2)
            ->and($block->buttons[0]->callback_data)->toBe('confirm')
            ->and($block->buttons[1]->callback_data)->toBe('cancel');
    });
});
