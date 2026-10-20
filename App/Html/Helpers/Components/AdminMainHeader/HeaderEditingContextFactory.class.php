<?php

declare(strict_types=1);

final class HeaderEditingContextFactory
{
    public function fromFormValues(array|Entity $formValues): HeaderEditingContext
    {
        if (!$formValues instanceof Entity) {
            return HeaderEditingContext::none();
        }

        if (!$formValues->entityKeyIsInitialzed()) {
            return HeaderEditingContext::none();
        }

        return new HeaderEditingContext(
            isEditing: true,
            idFieldName: $formValues->getEntityKeyField(),
            idValue: $formValues->getEntityPrimarykeyValue(),
        );
    }
}