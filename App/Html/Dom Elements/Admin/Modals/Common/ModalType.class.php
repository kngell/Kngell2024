<?php

declare(strict_types=1);

enum ModalType: string
{
    /** Read-only acknowledgment. No submit, no feedback channels. */
    case INFO = 'info';

    /** User submits a form or action. Stays open on error, closes on success. */
    case FORM = 'form';

    /** Auth flow. Same as FORM, but success redirects instead of toasting. */
    case AUTH = 'auth';

    /**
     * Destructive-action confirmation. Acts as a pre-flight gate: closes
     * the instant the user confirms; result feedback renders at the
     * page level (above the table).
     */
    case CONFIRMATION = 'confirmation';
}