<?php

declare(strict_types=1);

class StockEventModel extends AbstractSaveModel
{
    public function markProjected(int $eventId, DateTimeImmutable $at): void
    {
        $save = $this->save([
            'id' => $eventId,
            'projected_at' => $at->format('Y-m-d H:i:s'),
        ]);

        if (!$save->isSuccess()) {
            throw new RuntimeException(
                "Failed to mark stock event #{$eventId} as projected.",
            );
        }
    }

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