<?php

declare(strict_types=1);

trait ResolveVariantTrait
{
    protected ?EntityVariantInterface $variant = null;

    private function resolveVariantFromParam(?string $raw = null): ?EntityVariantInterface
    {
        $crud = $this->currentMeta?->crud;
        if ($crud === null || $crud->variantEnumClass === null) {
            $this->variant = null;
            return null;
        }

        /** @var class-string<EntityVariantInterface> $enumClass */
        $enumClass = $crud->variantEnumClass;

        if (!enum_exists($enumClass)
            || !is_subclass_of($enumClass, EntityVariantInterface::class)
        ) {
            throw new RuntimeException(sprintf(
                'variantEnumClass "%s" must be an enum implementing %s',
                $enumClass,
                EntityVariantInterface::class,
            ));
        }

        $raw ??= $crud->variantRequestKey !== null
            ? $this->request->get($crud->variantRequestKey)
            : null;

        if ($raw === null || $raw === '') {
            if ($crud->variantRequired) {
                throw new InvalidArgumentException(sprintf(
                    'Variant "%s" is required for entity "%s"',
                    $crud->variantRequestKey ?? 'variant',
                    $this->currentMeta->key->value,
                ));
            }
            $this->variant = null;
            return null;
        }

        $resolved = $this->tryResolveVariant($enumClass, $raw);

        if ($resolved === null) {
            throw new InvalidArgumentException(sprintf(
                'Unknown %s value "%s"',
                $enumClass,
                $raw,
            ));
        }

        $this->variant = $resolved;

        return $this->variant;
    }

    /**
     * @param class-string $enumClass
     */
    private function tryResolveVariant(
        string $enumClass,
        string $value,
    ): ?EntityVariantInterface {
        if (!is_subclass_of($enumClass, BackedEnum::class)) {
            throw new RuntimeException(sprintf(
                '"%s" is not a backed enum',
                $enumClass,
            ));
        }

        $case = $enumClass::tryFrom($value);

        return $case instanceof EntityVariantInterface ? $case : null;
    }
}