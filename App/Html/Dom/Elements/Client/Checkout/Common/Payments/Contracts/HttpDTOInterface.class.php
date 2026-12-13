<?php

declare(strict_types=1);
interface HttpDTOInterface extends SerializableDTOInterface
{
    public static function fromRequest(array $data): self;
}