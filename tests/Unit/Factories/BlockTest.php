<?php

use Mk4U\TGram\Core\Entities\InputRichBlock;
use Mk4U\TGram\Core\Entities\InputRichBlockAnchor;
use Mk4U\TGram\Core\Entities\InputRichBlockAnimation;
use Mk4U\TGram\Core\Entities\InputRichBlockAudio;
use Mk4U\TGram\Core\Entities\InputRichBlockBlockQuotation;
use Mk4U\TGram\Core\Entities\InputRichBlockButtons;
use Mk4U\TGram\Core\Entities\InputRichBlockCollage;
use Mk4U\TGram\Core\Entities\InputRichBlockDetails;
use Mk4U\TGram\Core\Entities\InputRichBlockDivider;
use Mk4U\TGram\Core\Entities\InputRichBlockDocument;
use Mk4U\TGram\Core\Entities\InputRichBlockExpandableBlockQuotation;
use Mk4U\TGram\Core\Entities\InputRichBlockFooter;
use Mk4U\TGram\Core\Entities\InputRichBlockList;
use Mk4U\TGram\Core\Entities\InputRichBlockMap;
use Mk4U\TGram\Core\Entities\InputRichBlockMathematicalExpression;
use Mk4U\TGram\Core\Entities\InputRichBlockParagraph;
use Mk4U\TGram\Core\Entities\InputRichBlockPhoto;
use Mk4U\TGram\Core\Entities\InputRichBlockPreformatted;
use Mk4U\TGram\Core\Entities\InputRichBlockPullQuotation;
use Mk4U\TGram\Core\Entities\InputRichBlockSectionHeading;
use Mk4U\TGram\Core\Entities\InputRichBlockSlideshow;
use Mk4U\TGram\Core\Entities\InputRichBlockThinking;
use Mk4U\TGram\Core\Entities\InputRichBlockVideo;
use Mk4U\TGram\Core\Entities\InputRichBlockVoiceNote;
use Mk4U\TGram\Core\Factories\Rich\Block;
use Mk4U\TGram\Core\Factories\Rich\Button;

describe('Block', function () {
    test('paragraph', function () {
        $block = Block::paragraph('Hello world');

        expect($block)->toBeInstanceOf(InputRichBlockParagraph::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_PARAGRAPH)
            ->and($block->text)->toBe('Hello world');
    });

    test('heading', function () {
        $block = Block::heading('Title', 2);

        expect($block)->toBeInstanceOf(InputRichBlockSectionHeading::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_HEADING)
            ->and($block->text)->toBe('Title')
            ->and($block->size)->toBe(2);
    });

    test('heading default size', function () {
        $block = Block::heading('Title');

        expect($block->size)->toBe(1);
    });

    test('preformatted', function () {
        $block = Block::preformatted('echo "hello"', 'php');

        expect($block)->toBeInstanceOf(InputRichBlockPreformatted::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_PREFORMATTED)
            ->and($block->text)->toBe('echo "hello"')
            ->and($block->language)->toBe('php');
    });

    test('preformatted without language', function () {
        $block = Block::preformatted('code here');

        expect($block->text)->toBe('code here')
            ->and($block->language)->toBeNull();
    });

    test('footer', function () {
        $block = Block::footer('Footer text');

        expect($block)->toBeInstanceOf(InputRichBlockFooter::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_FOOTER)
            ->and($block->text)->toBe('Footer text');
    });

    test('divider', function () {
        $block = Block::divider();

        expect($block)->toBeInstanceOf(InputRichBlockDivider::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_DIVIDER);
    });

    test('thinking', function () {
        $block = Block::thinking('Thinking...');

        expect($block)->toBeInstanceOf(InputRichBlockThinking::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_THINKING)
            ->and($block->text)->toBe('Thinking...');
    });

    test('block quote', function () {
        $inner = [Block::paragraph('Quoted text')];
        $block = Block::blockQuote($inner, 'Author');

        expect($block)->toBeInstanceOf(InputRichBlockBlockQuotation::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_BLOCK_QUOTATION)
            ->and($block->credit)->toBe('Author');
    });

    test('block quote without credit', function () {
        $block = Block::blockQuote([Block::paragraph('text')]);

        expect($block->credit)->toBeNull();
    });

    test('pull quote', function () {
        $block = Block::pullQuote('Important quote', 'Source');

        expect($block)->toBeInstanceOf(InputRichBlockPullQuotation::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_PULL_QUOTATION)
            ->and($block->text)->toBe('Important quote')
            ->and($block->credit)->toBe('Source');
    });

    test('photo', function () {
        $block = Block::photo('file_id_123', 'Caption text', 'Photo credit');

        expect($block)->toBeInstanceOf(InputRichBlockPhoto::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_PHOTO)
            ->and($block->photo)->not->toBeNull()
            ->and($block->photo->media)->toBe('file_id_123')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Caption text')
            ->and($block->caption->credit)->toBe('Photo credit');
    });

    test('photo without caption', function () {
        $block = Block::photo('file_id_456');

        expect($block->type)->toBe(InputRichBlock::TYPE_PHOTO)
            ->and($block->caption)->toBeNull();
    });

    test('video', function () {
        $block = Block::video('video_file_id', 'Video caption', 'Video credit');

        expect($block)->toBeInstanceOf(InputRichBlockVideo::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_VIDEO)
            ->and($block->video)->not->toBeNull()
            ->and($block->video->media)->toBe('video_file_id')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Video caption');
    });

    test('audio', function () {
        $block = Block::audio('audio_file_id', 'Song title', 'Artist');

        expect($block)->toBeInstanceOf(InputRichBlockAudio::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_AUDIO)
            ->and($block->audio)->not->toBeNull()
            ->and($block->audio->media)->toBe('audio_file_id')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Song title')
            ->and($block->caption->credit)->toBe('Artist');
    });

    test('animation', function () {
        $block = Block::animation('gif_file_id', 'GIF caption');

        expect($block)->toBeInstanceOf(InputRichBlockAnimation::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_ANIMATION)
            ->and($block->animation)->not->toBeNull()
            ->and($block->animation->media)->toBe('gif_file_id')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('GIF caption');
    });

    test('voice note', function () {
        $block = Block::voiceNote('voice_file_id', 'Voice caption', 'Speaker');

        expect($block)->toBeInstanceOf(InputRichBlockVoiceNote::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_VOICE_NOTE)
            ->and($block->voice_note)->not->toBeNull()
            ->and($block->voice_note->media)->toBe('voice_file_id')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Voice caption')
            ->and($block->caption->credit)->toBe('Speaker');
    });

    test('list', function () {
        $block = Block::list([
            Block::paragraph('Item 1'),
            Block::paragraph('Item 2'),
        ]);

        expect($block)->toBeInstanceOf(InputRichBlockList::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_LIST)
            ->and($block->items)->toBeArray()
            ->and($block->items)->toHaveCount(2);
    });

    test('details', function () {
        $block = Block::details('Click to expand', [Block::paragraph('Hidden content')], true);

        expect($block)->toBeInstanceOf(InputRichBlockDetails::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_DETAILS)
            ->and($block->summary)->toBe('Click to expand')
            ->and($block->is_open)->toBeTrue();
    });

    test('details default closed', function () {
        $block = Block::details('Summary', []);

        expect($block->is_open)->toBeFalse();
    });

    test('collage', function () {
        $block = Block::collage(
            [Block::photo('img1'), Block::photo('img2')],
            'Collage caption',
            'Credit'
        );

        expect($block)->toBeInstanceOf(InputRichBlockCollage::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_COLLAGE)
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Collage caption');
    });

    test('slideshow', function () {
        $block = Block::slideshow(
            [Block::photo('slide1'), Block::photo('slide2')],
            'Slideshow caption'
        );

        expect($block)->toBeInstanceOf(InputRichBlockSlideshow::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_SLIDESHOW)
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Slideshow caption');
    });

    test('map', function () {
        $block = Block::map(
            ['latitude' => 40.71, 'longitude' => -74.00],
            15,
            400,
            300,
            'Map caption'
        );

        expect($block)->toBeInstanceOf(InputRichBlockMap::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_MAP)
            ->and($block->width)->toBe(400)
            ->and($block->height)->toBe(300);
    });

    test('math', function () {
        $block = Block::math('E = mc^2');

        expect($block)->toBeInstanceOf(InputRichBlockMathematicalExpression::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_MATHEMATICAL_EXPRESSION)
            ->and($block->expression)->toBe('E = mc^2');
    });

    test('anchor', function () {
        $block = Block::anchor('section1');

        expect($block)->toBeInstanceOf(InputRichBlockAnchor::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_ANCHOR)
            ->and($block->name)->toBe('section1');
    });

    test('table returns table builder', function () {
        $table = Block::table();

        expect($table)->toBeInstanceOf(\Mk4U\TGram\Core\Factories\Rich\Table::class);
    });

    test('media blocks without caption or credit', function () {
        $photo = Block::photo('id');

        expect($photo->caption)->toBeNull();

        $video = Block::video('id');

        expect($video->caption)->toBeNull();

        $audio = Block::audio('id');

        expect($audio->caption)->toBeNull();

        $animation = Block::animation('id');

        expect($animation->caption)->toBeNull();

        $voice = Block::voiceNote('id');

        expect($voice->caption)->toBeNull();
    });

    test('media blocks with caption only', function () {
        $photo = Block::photo('id', 'Caption only');

        expect($photo->caption->text)->toBe('Caption only')
            ->and($photo->caption->credit)->toBeNull();
    });

    test('buttons', function () {
        $buttons = [
            Button::make('Visit')->url('https://example.com')->build(),
            Button::make('Action')->callback('do_it')->build(),
        ];
        $block = Block::buttons($buttons, 'left');

        expect($block)->toBeInstanceOf(InputRichBlockButtons::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_BUTTONS)
            ->and($block->buttons)->toHaveCount(2)
            ->and($block->align)->toBe('left');
    });

    test('buttons default align', function () {
        $block = Block::buttons([]);

        expect($block->align)->toBe('center');
    });

    test('document', function () {
        $block = Block::document('file_id_abc', 'Doc caption', 'Doc credit');

        expect($block)->toBeInstanceOf(InputRichBlockDocument::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_DOCUMENT)
            ->and($block->document)->not->toBeNull()
            ->and($block->document->media)->toBe('file_id_abc')
            ->and($block->caption)->not->toBeNull()
            ->and($block->caption->text)->toBe('Doc caption')
            ->and($block->caption->credit)->toBe('Doc credit');
    });

    test('document without caption', function () {
        $block = Block::document('file_id_xyz');

        expect($block->caption)->toBeNull()
            ->and($block->document->media)->toBe('file_id_xyz');
    });

    test('expandable block quotation', function () {
        $block = Block::expandableBlockQuotation('Expandable text', 'Author');

        expect($block)->toBeInstanceOf(InputRichBlockExpandableBlockQuotation::class)
            ->and($block->type)->toBe(InputRichBlock::TYPE_EXPANDABLE_BLOCK_QUOTATION)
            ->and($block->text)->toBe('Expandable text')
            ->and($block->credit)->toBe('Author');
    });

    test('expandable block quotation without credit', function () {
        $block = Block::expandableBlockQuotation('Hidden content');

        expect($block->text)->toBe('Hidden content')
            ->and($block->credit)->toBeNull();
    });
});
