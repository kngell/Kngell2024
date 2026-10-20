<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Exercises buildFeedbackBlock() indirectly through a minimal
 * trait-consuming test double. No full controller instantiation.
 */
final class AjaxResponseTraitTest extends TestCase
{
    public function testFeedbackBlockIncludesAllCompositionFieldsWhenProvided(): void
    {
        $host = new class () {
            use AjaxResponseTrait;

            public function exposeBuild(string $msg, MessageType $type, ?FeedbackOptions $opts): array
            {
                return $this->buildFeedbackBlock($msg, $type, null, $opts);
            }
        };

        $opts = FeedbackOptions::default()
            ->withKind(ChannelKind::TABLE_FLASH)
            ->withStrategy(ChannelStrategy::SINGLE)
            ->withPlacement(PlacementStrategy::BEFORE_TABLE)
            ->withDuration(3000);

        $block = $host->exposeBuild('Saved', MessageType::SUCCESS, $opts);

        self::assertSame('table-flash', $block['kind']);
        self::assertSame('single', $block['strategy']);
        self::assertSame('before-table', $block['placement']);
        self::assertSame('success', $block['type']);
        self::assertSame('Saved', $block['message']);
        self::assertSame(3000, $block['duration']);
        self::assertArrayNotHasKey('operation', $block['extra']);
    }

    public function testFeedbackBlockDefaultsCompositionFieldsToNull(): void
    {
        $host = new class () {
            use AjaxResponseTrait;

            public function exposeBuild(string $msg, MessageType $type, ?FeedbackOptions $opts): array
            {
                return $this->buildFeedbackBlock($msg, $type, null, $opts);
            }
        };

        $block = $host->exposeBuild('Saved', MessageType::SUCCESS, null);

        self::assertNull($block['kind']);
        self::assertNull($block['strategy']);
        self::assertNull($block['placement']);
        self::assertSame('success', $block['type']);
    }
}