<?php

declare(strict_types=1);

trait ChangeDetectionTrait
{
    protected function hasActionableChanges(array $inputData, EntityManagerInterface $em): bool
    {
        if (!empty($inputData)) {
            return true;
        }
        if (!empty($em->getDirtyData())) {
            return true;
        }

        return false;
    }

    protected function getConsolidatedData(array $inputData, EntityManagerInterface $em): array
    {
        if (is_array($inputData) && count($inputData) === 1) {
            $inputData = reset($inputData);
            if ($inputData instanceof Entity) {
                $inputData = $inputData->toArray();
            }
        }
        return array_merge($inputData, $em->getDirtyData());
    }

    /**
     * Canonicalize bulk-update rows into a single source of truth.
     *
     * Contract:
     *
     *   - If $inputData is non-empty, it is authoritative. The caller
     *     supplied explicit rows (via ->set($rows) or ->data($rows)),
     *     and they are used verbatim, with key-field hydration from the
     *     entity when a row is missing its PK.
     *
     *   - If $inputData is empty, fall back to the entity manager's
     *     dirty data. This is the path taken by the derived-table
     *     COALESCE strategy, which reads column *names* but not values.
     *
     *   - NEVER concatenate the two sources. Concatenation produces
     *     duplicate ids with divergent column sets, which silently
     *     corrupts strategies that consume per-row values (CASE_WHEN,
     *     upsert) and is dead weight for strategies that don't
     *     (derived-table). This was the root cause of the duplicate-row
     *     bug observed when the CASE_WHEN strategy was first wired up.
     *
     * Result invariant: one row per primary key, with all available
     * columns merged into a single associative array per id.
     *
     * @param array $inputData Explicit rows from the caller (may be empty)
     *
     * @return array List of associative arrays, each carrying its PK
     */
    protected function getConsolidateDataWithIds(array $inputData = []): array
    {
        $keyField = $this->em->getEntityKeyField();
        $entities = $this->em->getEntity();

        $source = $inputData !== [] ? $inputData : $this->em->getDirtyData();

        $result = [];
        foreach ($source as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            // Hydrate the key field from the entity when the row lacks it.
            // Positional alignment ($entities[$index]) mirrors the historical
            // assumption of this method: dirty data and entity list are
            // produced in the same order by the entity manager.
            if (!isset($row[$keyField])) {
                $entity = $entities[$index] ?? null;
                if ($entity instanceof Entity) {
                    $row[$keyField] = $entity->getEntityPrimarykeyValue();
                }
            }

            $result[] = $row;
        }

        return $result;
    }
}