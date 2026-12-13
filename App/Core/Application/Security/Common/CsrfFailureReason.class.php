<?php

declare(strict_types=1);

enum CsrfFailureReason: string
{
    public function isRetryable(): bool
    {
        return match ($this) {
            self::TOKEN_MISMATCH => true,
            self::FORM_NAME_INVALID => true,
            self::TOKEN_MISSING => false,
            self::ORIGIN_MISMATCH => false,
        };
    }

    public function defaultMessage(): ?string
    {
        return match ($this) {
            self::TOKEN_MISMATCH => null,
            self::FORM_NAME_INVALID => null,
            self::TOKEN_MISSING => 'Security check failed. Please refresh the page.',
            self::ORIGIN_MISMATCH => 'Security check failed. Please refresh the page.',
        };
    }
    case TOKEN_MISMATCH = 'token_mismatch';        // stale token — retryable
    case TOKEN_MISSING = 'token_missing';          // no token sent — client bug
    case FORM_NAME_INVALID = 'form_name_invalid';  // frm_name mismatch — retryable
    case ORIGIN_MISMATCH = 'origin_mismatch';      // cross-origin — security
}