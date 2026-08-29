<?php

declare(strict_types=1);

final class CheckoutResult
{
    private function __construct(
        public readonly OperationStatus $status,
        public readonly string $message = '',
        public readonly array $errors = [],
        public readonly array $data = [],
        public readonly int $progress = 0,
        public readonly ?string $cartSummaryHtml = null,
        public readonly ?array $shippingMethods = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?array $verdict = null,
        public readonly HttpStatusCode $statusCode = HttpStatusCode::HTTP_OK,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->status === OperationStatus::SUCCESS;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function toArray(): array
    {
        $result = [
            'success' => $this->isSuccess(),
            'message' => $this->message,
            'status' => $this->status->value,
        ];

        if ($this->hasErrors()) {
            $result['errors'] = $this->errors;
        }

        if (!empty($this->data)) {
            $result['data'] = $this->data;
        }

        if ($this->progress > 0) {
            $result['progress'] = $this->progress;
        }

        if ($this->cartSummaryHtml !== null) {
            $result['cartSummaryHtml'] = $this->cartSummaryHtml;
        }

        if ($this->shippingMethods !== null) {
            $result['shippingMethods'] = $this->shippingMethods;
        }

        if ($this->verdict !== null) {
            $result['verdict'] = $this->verdict;
        }

        if ($this->redirectUrl !== null) {
            $result['redirect'] = $this->redirectUrl;
        }

        return $result;
    }

    public static function success(
        string $message,
        array $data = [],
        int $progress = 0,
        ?string $cartSummaryHtml = null,
        ?array $shippingMethods = null,
        ?string $redirectUrl = null,
        ?array $verdict = null,
    ): self {
        return new self(
            status: OperationStatus::SUCCESS,
            message: $message,
            data: $data,
            progress: $progress,
            cartSummaryHtml: $cartSummaryHtml,
            shippingMethods: $shippingMethods,
            redirectUrl: $redirectUrl,
            verdict: $verdict,
        );
    }

    public static function validationError(
        array $errors,
        string $message = 'Please fix the errors below.',
        array $data = [],
    ): self {
        // ✅ Normalize field names for JavaScript
        $normalizedErrors = self::normalizeFieldNames($errors);

        return new self(
            status: OperationStatus::VALIDATION_ERROR,
            message: $message,
            errors: $normalizedErrors,
            data: $data,
            statusCode: HttpStatusCode::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function error(
        string $message,
        string $errorCode = 'STEP_ERROR',
        array $data = [],
        HttpStatusCode $statusCode = HttpStatusCode::HTTP_BAD_REQUEST,
    ): self {
        return new self(
            status: OperationStatus::VALIDATION_ERROR,
            message: $message,
            data: array_merge($data, ['errorCode' => $errorCode]),
            statusCode: $statusCode,
        );
    }

    private static function normalizeFieldNames(array $errors): array
    {
        $normalized = [];

        foreach ($errors as $field => $messages) {
            // Convert dot notation to bracket notation
            if (str_contains($field, '.')) {
                $parts = explode('.', $field);
                $fieldName = $parts[0];

                for ($i = 1; $i < count($parts); $i++) {
                    $fieldName .= '[' . $parts[$i] . ']';
                }

                $normalized[$fieldName] = $messages;
            } else {
                $normalized[$field] = $messages;
            }
        }

        return $normalized;
    }
}