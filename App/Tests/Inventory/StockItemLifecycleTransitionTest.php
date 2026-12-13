<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StockItemLifecycleTransitionTest extends TestCase
{
    #[DataProvider('legalTransitions')]
    public function test_legal(StockLifecycleStatus $from, StockLifecycleStatus $to): void
    {
        self::assertTrue(StockItemLifecycleTransition::canTransition($from, $to));
    }

    #[DataProvider('illegalTransitions')]
    public function test_illegal(StockLifecycleStatus $from, StockLifecycleStatus $to): void
    {
        self::assertFalse(StockItemLifecycleTransition::canTransition($from, $to));
    }

    public function test_self_transitions_are_all_illegal(): void
    {
        foreach (StockLifecycleStatus::cases() as $status) {
            self::assertFalse(
                StockItemLifecycleTransition::canTransition($status, $status),
                "Self-transition {$status->value} must be illegal.",
            );
        }
    }

    public function test_assert_throws_on_self_transition(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/current status/');
        StockItemLifecycleTransition::assertCanTransition(
            StockLifecycleStatus::RECEIVED,
            StockLifecycleStatus::RECEIVED,
            itemId: 42,
        );
    }

    public function test_assert_throws_on_illegal_transition_with_item_id(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/#42/');
        StockItemLifecycleTransition::assertCanTransition(
            StockLifecycleStatus::DEPLETED,
            StockLifecycleStatus::AVAILABLE,
            itemId: 42,
        );
    }

    public function test_allowed_targets_returns_expected_set(): void
    {
        $targets = StockItemLifecycleTransition::allowedTargets(StockLifecycleStatus::RECEIVED);
        self::assertContains(StockLifecycleStatus::AVAILABLE, $targets);
        self::assertContains(StockLifecycleStatus::DEPLETED, $targets);
        self::assertCount(4, $targets);
    }

    public function test_depleted_has_no_targets(): void
    {
        self::assertSame([], StockItemLifecycleTransition::allowedTargets(StockLifecycleStatus::DEPLETED));
    }

    public static function legalTransitions(): array
    {
        return [
            'received → quarantined' => [StockLifecycleStatus::RECEIVED,    StockLifecycleStatus::QUARANTINED],
            'received → available' => [StockLifecycleStatus::RECEIVED,    StockLifecycleStatus::AVAILABLE],
            'received → rejected' => [StockLifecycleStatus::RECEIVED,    StockLifecycleStatus::REJECTED],
            'received → depleted' => [StockLifecycleStatus::RECEIVED,    StockLifecycleStatus::DEPLETED],
            'quarantined → available' => [StockLifecycleStatus::QUARANTINED, StockLifecycleStatus::AVAILABLE],
            'quarantined → rejected' => [StockLifecycleStatus::QUARANTINED, StockLifecycleStatus::REJECTED],
            'quarantined → depleted' => [StockLifecycleStatus::QUARANTINED, StockLifecycleStatus::DEPLETED],
            'available → quarantined' => [StockLifecycleStatus::AVAILABLE,   StockLifecycleStatus::QUARANTINED],
            'available → rejected' => [StockLifecycleStatus::AVAILABLE,   StockLifecycleStatus::REJECTED],
            'available → depleted' => [StockLifecycleStatus::AVAILABLE,   StockLifecycleStatus::DEPLETED],
            'rejected → depleted' => [StockLifecycleStatus::REJECTED,    StockLifecycleStatus::DEPLETED],
        ];
    }

    public static function illegalTransitions(): array
    {
        return [
            'depleted → received' => [StockLifecycleStatus::DEPLETED, StockLifecycleStatus::RECEIVED],
            'depleted → available' => [StockLifecycleStatus::DEPLETED, StockLifecycleStatus::AVAILABLE],
            'depleted → quarantined' => [StockLifecycleStatus::DEPLETED, StockLifecycleStatus::QUARANTINED],
            'depleted → rejected' => [StockLifecycleStatus::DEPLETED, StockLifecycleStatus::REJECTED],
            'rejected → received' => [StockLifecycleStatus::REJECTED, StockLifecycleStatus::RECEIVED],
            'rejected → available' => [StockLifecycleStatus::REJECTED, StockLifecycleStatus::AVAILABLE],
            'rejected → quarantined' => [StockLifecycleStatus::REJECTED, StockLifecycleStatus::QUARANTINED],
        ];
    }
}