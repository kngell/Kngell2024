<?php

declare(strict_types=1);
final readonly class TypePresenterFactoryResolver
{
    public function __construct(
        private readonly TranslatorServiceInterface $translator,
        private readonly ObfuscatorManager $obfuscator,
        private readonly RegionContextInterface $regionContext,
        private readonly MoneyPresenter $moneyPresenter,
    ) {
    }

    public function create(): TypePresenterFactory
    {
        return new TypePresenterFactory(
            $this->translator,
            $this->obfuscator,
            $this->regionContext,
            $this->moneyPresenter,
        );
    }
}