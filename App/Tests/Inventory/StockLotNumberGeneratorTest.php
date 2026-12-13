<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockLotNumberGeneratorTest extends TestCase
{
    private StockLotNumberGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new StockLotNumberGenerator();
    }

    public function test_format_is_prefix_date_movement_id(): void
    {
        $movement = $this->movement(id: 42, createdAt: new DateTimeImmutable('2026-09-27 10:00:00'));
        self::assertSame('L-20260927-42', $this->generator->generateForMovement($movement));
    }

    public function test_same_movement_produces_same_lot(): void
    {
        $movement = $this->movement(id: 42, createdAt: new DateTimeImmutable('2026-09-27'));
        self::assertSame(
            $this->generator->generateForMovement($movement),
            $this->generator->generateForMovement($movement),
        );
    }

    public function test_different_movements_produce_different_lots(): void
    {
        $a = $this->movement(id: 1, createdAt: new DateTimeImmutable('2026-09-27'));
        $b = $this->movement(id: 2, createdAt: new DateTimeImmutable('2026-09-27'));
        self::assertNotSame(
            $this->generator->generateForMovement($a),
            $this->generator->generateForMovement($b),
        );
    }

    public function test_restore_appends_event_id_suffix(): void
    {
        $movement = $this->movement(id: 42, createdAt: new DateTimeImmutable('2026-09-27'));
        self::assertSame(
            'L-20260927-42-R77',
            $this->generator->generateForRestore($movement, 77),
        );
    }

    public function test_throws_when_created_at_missing(): void
    {
        $this->expectException(DomainException::class);
        $m = new StockMovement();
        $m->setId(42);
        $this->generator->generateForMovement($m);
    }

    private function movement(int $id, DateTimeImmutable $createdAt): StockMovement
    {
        $m = new StockMovement();
        $m->setId($id);
        $m->setCreatedAt($createdAt);
        return $m;
    }
}