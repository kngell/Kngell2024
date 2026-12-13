<?php

declare(strict_types=1);
interface ClockInterface
{
    public function now(): DateTimeImmutable;
}