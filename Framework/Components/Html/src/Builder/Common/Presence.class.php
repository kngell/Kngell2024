<?php

declare(strict_types=1);

final class Presence
{
    private function __construct(private readonly string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public static function of(string $name): self
    {
        return new self($name);
    }

    // NOTE: deliberately no __toString() — a Presence must never be
    // silently cast to a string. If it is, that's a bug and PHP should
    // throw "Object of class Presence could not be converted to string".
}