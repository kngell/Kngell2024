<?php

declare(strict_types=1);

class BackDatingValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly int|string|array $ruleValue,
        private readonly Model $md,
        private readonly ?array $formData,
        private readonly string $fieldName,
    ) {
        parent::__construct();
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false;
        }
        if (empty($this->errorParams['message'])) {
            return false;
        }

        [$days, $ignoreEdit] = $this->parseRuleValue();
        if ($days < 0) {
            return false;
        }

        $value = $this->trimString($this->inputValue);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return false; // DateFormatValidator owns format errors
        }

        if ($ignoreEdit && $this->isUnchangedOnEdit($value)) {
            return false;
        }

        $cutoff = (new DateTimeImmutable('today'))->modify("-{$days} days");

        if ($date < $cutoff) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display, $days),
                $this->errorParams['classes'] ?? [],
            );
        }
        return false;
    }

    /** @return array{0:int,1:bool} */
    private function parseRuleValue(): array
    {
        $raw = $this->ruleValue;

        if (is_int($raw)) {
            return [$raw, false];
        }

        if (is_string($raw)) {
            if (preg_match('/^\s*(\d+)\s*(?:&\s*ignore_edit\s*)?$/i', $raw, $m)) {
                return [(int) $m[1], str_contains(strtolower($raw), 'ignore_edit')];
            }
            return [-1, false];
        }

        if (is_array($raw)) {
            $days = (int) ($raw['days'] ?? -1);
            $ignore = (string) ($raw['ignore'] ?? '') === 'edit';
            return [$days, $ignore];
        }

        return [-1, false];
    }

    private function isUnchangedOnEdit(string $value): bool
    {
        $currentId = $this->getCurrentRecordId();
        if ($currentId === null) {
            return false; // create mode
        }

        $entity = $this->md->getEntity();
        $pkField = $entity->getEntityKeyField();

        $record = $this->md->one([$pkField => $currentId]);
        if (!$record->exists()) {
            return false;
        }

        /** @var Entity $existing */
        $existing = $record->asClass();

        // Entity resolves column ↔ property mapping itself.
        $stored = $existing->getFieldValue($this->extractFieldName($this->fieldName));
        $storedDate = $this->normalizeStoredDate($stored);
        if ($storedDate === null) {
            return false;
        }

        return $storedDate === $value;
    }

    private function normalizeStoredDate(mixed $stored): ?string
    {
        if ($stored instanceof DateTimeImmutable) {
            return $stored->format('Y-m-d');
        }
        if ($stored instanceof DateTimeInterface) {
            return (new DateTimeImmutable($stored->format('Y-m-d H:i:s')))->format('Y-m-d');
        }
        if (is_string($stored)) {
            // Covers DATETIME columns returned as string.
            $trimmed = trim($stored);
            return $trimmed !== '' ? substr($trimmed, 0, 10) : null;
        }
        return null;
    }

    private function getCurrentRecordId(): mixed
    {
        if ($this->formData === null) {
            return null;
        }

        $entity = $this->md->getEntity();
        $pkField = $entity->getEntityKeyField();

        if (isset($this->formData[$pkField])) {
            return $this->md->deobsfuscated($pkField, $this->formData[$pkField]);
        }

        if (str_contains($this->fieldName, '[')) {
            preg_match_all('/[^[\]]+/', $this->fieldName, $matches);
            $keys = $matches[0];
            array_pop($keys);

            $cursor = $this->formData;
            foreach ($keys as $key) {
                if (!isset($cursor[$key]) || !is_array($cursor[$key])) {
                    $cursor = null;
                    break;
                }
                $cursor = $cursor[$key];
            }

            if (is_array($cursor)) {
                $rawId = $cursor[$pkField] ?? $cursor['id'] ?? null;
                if ($rawId !== null) {
                    return $this->md->deobsfuscated($pkField, $rawId);
                }
            }
        }

        foreach (['id', 'ID', 'Id'] as $key) {
            if (isset($this->formData[$key])) {
                return $this->md->deobsfuscated($pkField, $this->formData[$key]);
            }
        }

        return null;
    }
}