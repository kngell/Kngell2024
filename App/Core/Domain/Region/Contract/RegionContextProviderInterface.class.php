<?php

declare(strict_types=1);

interface RegionContextProviderInterface
{
    public function getRegionContext(): RegionContextInterface;
}