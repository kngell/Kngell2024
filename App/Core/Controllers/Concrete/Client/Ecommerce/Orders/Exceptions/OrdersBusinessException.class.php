<?php

declare(strict_types=1);

class OrdersBusinessException extends BaseException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 400);
    }
}