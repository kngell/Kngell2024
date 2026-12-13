<?php

declare(strict_types=1);
interface TableConfigProviderInterface
{
    public function createTableConfig(): TableConfig;
}