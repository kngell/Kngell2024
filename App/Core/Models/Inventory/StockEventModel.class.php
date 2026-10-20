<?php

declare(strict_types=1);

class StockEventModel extends AbstractSaveModel
{
    #[Override]
    protected function validateData(array $data): void
    {
    }

    #[Override]
    protected function generateMissingFields(array $data): array
    {
        return $data;
    }

    //  #[Override]
    // public function save(null|array|Entity $data = null, array $conditions = []): QueryResult
    // {
    //     if (is_array($data)) {
    //         $data = $this->domainRules->apply($data);
    //     }

    //     return parent::save($data, $conditions);
    // }
}