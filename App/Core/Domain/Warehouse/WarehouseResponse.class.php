<?php

declare(strict_types=1);

class WarehouseResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    public function __construct(
        array $image,
        ?WarehouseShow $warehouse,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $warehouse, $isDefault);
    }

    public function getEntity(): ?WarehouseShow
    {
        $entity = parent::getEntity();
        return $entity instanceof WarehouseShow ? $entity : null;
    }

    public function getWarehouseId(): ?int
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return null;
        }
        return $entity->getId();   // ← raw id, not show()'d
    }

    #[Override]
    public function getPresentationData(?HtmlSectionPresentationService $presentation = null): array
    {
        $warehouse = $this->getEntity();
        return [
            'id' => $this->show($warehouse, 'id'),
            'name' => $this->show($warehouse, 'name'),
            'code' => $this->show($warehouse, 'code'),
        ];
    }

    #[Override]
    public function getImage(): array
    {
        return [];
    }
}