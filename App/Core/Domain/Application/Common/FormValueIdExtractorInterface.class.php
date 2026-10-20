<?php

declare(strict_types=1);

interface FormValueIdExtractorInterface
{
    public function extract(array|object $formValues, ?string $explicitId = null): null|string|int;
}