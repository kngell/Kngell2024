<?php

declare(strict_types=1);

interface TypePresenterFactoryProviderInterface
{
    public function getPresenterFactory(): TypePresenterFactory;
}