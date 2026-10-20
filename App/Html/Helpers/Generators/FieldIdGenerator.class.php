<?php

declare(strict_types=1);

class FieldIdGenerator
{
    /** @var array<string, string> Cache of generated IDs by field signature */
    private array $idCache = [];

    /** @var array<string, int> Tracker for duplicate IDs */
    private array $idTracker = [];

    /** @var array<string, true> IDs issued by this generator */
    private array $issued = [];

    private int $globalCounter = 0;

    public function generateId(string $formId, array $field = []): string
    {
        $signature = $this->createSignature($formId, $field);

        if (isset($this->idCache[$signature])) {
            return $this->idCache[$signature];
        }

        if (!empty($field['id'])) {
            $explicit = (string) $field['id'];

            // Already issued by us (e.g. written back into the field): keep as is
            if (isset($this->issued[$explicit])) {
                return $this->idCache[$signature] = $explicit;
            }

            return $this->idCache[$signature] = $this->getUniqueId($explicit);
        }

        $identifier = $field['key'] ?? $field['name'] ?? 'field';
        $normalizedId = $this->normalizeIdentifier($identifier);

        if (isset($field['_globalIndex'])) {
            $baseId = $formId . '_' . $normalizedId . '_' . $field['_globalIndex'];
        } else {
            $this->globalCounter++;
            $baseId = $formId . '_' . $normalizedId . '_' . $this->globalCounter;
        }

        return $this->idCache[$signature] = $this->getUniqueId($baseId);
    }

    public function getUniqueId(?string $id = null): string
    {
        $id ??= 'fieldId';

        if (!isset($this->idTracker[$id])) {
            $this->idTracker[$id] = 1;
            $this->issued[$id] = true;
            return $id;
        }

        do {
            $candidate = $id . '_' . $this->idTracker[$id]++;
        } while (isset($this->idTracker[$candidate]));

        $this->idTracker[$candidate] = 1;
        $this->issued[$candidate] = true;

        return $candidate;
    }

    public function reset(): void
    {
        $this->idCache = [];
        $this->idTracker = [];
        $this->issued = [];
        $this->globalCounter = 0;
    }

    public function getTrackedIds(): array
    {
        return array_keys($this->idTracker);
    }

    public function isIdUsed(string $id): bool
    {
        return isset($this->idTracker[$id]);
    }

    private function normalizeIdentifier(string $identifier): string
    {
        $normalized = preg_replace('/[\[\]]/', '-', $identifier);
        return rtrim($normalized, '-');
    }

    private function createSignature(string $formId, array $field): string
    {
        return md5(implode('|', [
            $formId,
            $field['id'] ?? '',          // added
            $field['key'] ?? '',
            $field['name'] ?? '',
            $field['type'] ?? '',
            $field['_globalIndex'] ?? '',
            $field['_groupIndex'] ?? '',
            $field['_fieldIndex'] ?? '',
        ]));
    }
}