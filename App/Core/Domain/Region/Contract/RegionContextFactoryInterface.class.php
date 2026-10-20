<?php

declare(strict_types=1);
interface RegionContextFactoryInterface
{
    public function create(): RegionContextInterface;
}