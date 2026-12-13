<?php

declare(strict_types=1);

final class CartResponse extends AbstractBaseEntityResponse
{
    /**
     * @param array<int, array<string,mixed>> $items
     */
    public function __construct(
        array $image,
        ?UserCartShow $cart,
        private readonly array $items,
        private readonly int $totalCount,
        private readonly int|float $totalPrice,
        private readonly string $totalPriceFormatted,
        private readonly string $currencyCode,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $cart, $isDefault);
    }

    public function getEntity(): ?UserCartShow
    {
        /* @var UserCartShow|null */
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return [
            'items' => $this->items,
            'totalCount' => $this->totalCount,
            'totalPrice' => $this->totalPrice,
            'totalPriceFormatted' => $this->totalPriceFormatted,
            'currency' => $this->currencyCode,
            'isEmpty' => $this->totalCount === 0,
            'isDefault' => $this->isDefault(),
        ];
    }

    /** @return array<int, array<string,mixed>> */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotalCount(): int
    {
        return $this->totalCount;
    }

    public function getTotalPrice(): int|float
    {
        return $this->totalPrice;
    }

    public function getTotalPriceFormatted(): string
    {
        return $this->totalPriceFormatted;
    }

    public function getCurrencyCode(): string
    {
        return $this->currencyCode;
    }

    public function isEmpty(): bool
    {
        return $this->totalCount === 0;
    }
}