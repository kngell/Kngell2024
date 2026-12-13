<?php

declare(strict_types=1);

interface ReadServiceResponseInterface
{
    /**
     * Primary display data for this response.
     *
     * $presentation is optional: responses that format entity-backed values
     * can rely on EntityDisplayTrait internally. Consumers may pass it for
     * consistency, or when the response needs it for non-entity values.
     */
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array;
}