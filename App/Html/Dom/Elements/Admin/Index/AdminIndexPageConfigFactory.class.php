<?php

declare(strict_types=1);

class AdminIndexPageConfigFactory extends AbstractRegularPageConfigFactory
{
    #[Override]
    public function getEnumClass(): string
    {
        return '';
    }

    #[Override]
    public function getAssets(): array
    {
        return [
            'assets' => [
                'css/librairies/librairy',
                'css/backend/admin/admin',
                'js/librairies/librairy',
                'js/backend/main/main',
            ],
        ];
    }

    #[Override]
    public function getExpectedControllerClass(): ?string
    {
        return null;
    }

    protected function buildSections(): array
    {
        return [
        ];
    }
}