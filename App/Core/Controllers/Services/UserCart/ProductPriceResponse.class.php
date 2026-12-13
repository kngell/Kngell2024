<?php

declare(strict_types=1);

class ProductPriceResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;
    use ProductPriceTrait;

    public function getEntity(): ?ProductCollection
    {
        /* @var ProductCollection|null */
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        $entity = $this->getEntity();

        return array_merge(
            $this->getPriceData(),
            [
                'productId' => $entity?->getId(),
                'name' => $entity !== null ? $this->show($entity, 'name') : null,
                'slug' => $entity !== null ? $this->show($entity, 'slug') : null,
                'sku' => $entity !== null ? $this->show($entity, 'sku') : null,
                'imageUrl' => $this->getImageUrl(),
                'weight' => $entity !== null ? $this->show($entity, 'product_weight') : null,
                'isDefault' => $this->isDefault(),
            ],
        );
    }

    public function getImageUrl(): ?string
    {
        $img = $this->getEntity()?->getMainImage();
        if ($img !== null) {
            return $img;
        }

        return $this->image['fallback']['src'] ?? null;
    }
}