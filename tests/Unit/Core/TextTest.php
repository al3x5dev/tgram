<?php

use Mk4U\TGram\Config;
use Mk4U\TGram\Core\Text;

beforeEach(function () {
    resetTgramConfig([
        'token' => '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz',
        'abs_path' => '/tmp',
        'parse_mode' => 'HTML',
    ]);
});

describe('Text', function () {
    test('bold HTML', function () {
        expect(Text::bold('hello'))->toBe('<b>hello</b>');
    });

    test('bold Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::bold('hello'))->toBe('*hello*');
    });

    test('italic HTML', function () {
        expect(Text::italic('hello'))->toBe('<i>hello</i>');
    });

    test('italic Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::italic('hello'))->toBe('_hello_');
    });

    test('underline HTML', function () {
        expect(Text::underline('hello'))->toBe('<u>hello</u>');
    });

    test('underline Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::underline('hello'))->toBe('__hello__');
    });

    test('strikethrough HTML', function () {
        expect(Text::strikethrough('hello'))->toBe('<s>hello</s>');
    });

    test('strikethrough Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::strikethrough('hello'))->toBe('~hello~');
    });

    test('spoiler HTML', function () {
        expect(Text::spoiler('secret'))->toBe('<tg-spoiler>secret</tg-spoiler>');
    });

    test('spoiler Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::spoiler('secret'))->toBe('||secret||');
    });

    test('link HTML', function () {
        $result = Text::link('click here', 'https://example.com');

        expect($result)->toBe('<a href="https://example.com">click here</a>');
    });

    test('link Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        $result = Text::link('click here', 'https://example.com');

        expect($result)->toBe('[click here](https://example.com)');
    });

    test('mention', function () {
        $result = Text::mention('John', 123456);

        expect($result)->toBe('<a href="tg://user?id=123456">John</a>');
    });

    test('inline code HTML', function () {
        $result = Text::inlineCode('echo "hi"');

        expect($result)->toBe('<code>echo &quot;hi&quot;</code>');
    });

    test('inline code Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        $result = Text::inlineCode('echo "hi"');

        expect($result)->toBe('`echo "hi"`');
    });

    test('code block HTML', function () {
        $result = Text::codeBlock('echo "hi"', 'php');

        expect($result)->toBe('<pre><code class="language-php">echo &quot;hi&quot;</code></pre>');
    });

    test('code block without language', function () {
        $result = Text::codeBlock('hello');

        expect($result)->toBe('<pre>hello</pre>');
    });

    test('code block Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        $result = Text::codeBlock('hello', 'php');

        expect($result)->toBe("```php\nhello\n```");
    });

    test('block quote HTML', function () {
        expect(Text::blockQuote('quoted'))->toBe('<blockquote>quoted</blockquote>');
    });

    test('block quote Markdown', function () {
        Config::set('parse_mode', 'MarkdownV2');

        expect(Text::blockQuote('quoted'))->toBe('> quoted');
    });

    test('expandable block quote HTML', function () {
        expect(Text::expandableBlockQuote('expand'))->toBe('<blockquote expandable>expand</blockquote>');
    });

    test('sanitize HTML entities', function () {
        $result = Text::link('<script>alert("xss")</script>', 'https://example.com');

        expect($result)->not->toContain('<script>')
            ->and($result)->toContain('&lt;');
    });
});
