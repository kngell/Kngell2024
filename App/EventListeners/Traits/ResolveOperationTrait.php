<?php

declare(strict_types=1);

trait ResolveOperationTrait
{
    private function resolveOperation(array $payload): string
    {
        $operation = $payload['operation'];

        if (!in_array($operation, [
            FeedbackOperation::INSERT,
            FeedbackOperation::UPDATE,
            FeedbackOperation::DELETE,
        ], true)) {
            throw new EventRuntimeException(
                sprintf('Unsupported or missing operation: "%s"', $operation),
            );
        }

        return strtoupper($operation->value);
    }
}