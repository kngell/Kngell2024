<?php

declare(strict_types=1);

final readonly class EntityRoutes
{
    public function __construct(
        private EntityMetaRegistry $meta,
    ) {
    }

    public function listUrl(EntityKey $key, ?EntityVariantInterface $variant = null): string
    {
        if ($variant !== null) {
            return $variant->listRoute();
        }

        $crud = $this->crud($key);

        if ($crud->listRoute !== null) {
            return $crud->listRoute;
        }

        if ($key === EntityKey::CONTENT_BLOCK) {
            return ContentBlockLinks::LIST->value;
        }

        if (enum_exists($crud->linksEnumClass)) {
            foreach ($crud->linksEnumClass::cases() as $case) {
                if (in_array($case->name, ['LIST', 'INDEX', 'LIST_INDEX'], true)) {
                    return $case->value;
                }
            }
        }

        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $key->name));
        return '/admin/' . $snake . '-list/index';
    }

    public function editUrl(EntityKey $key, int $id, ?EntityVariantInterface $variant = null): string
    {
        if ($variant !== null) {
            return $variant->editRoute($id);
        }
        return $this->callLinks($key, 'getEditUrl', $id);
    }

    public function saveUrl(EntityKey $key, ?EntityVariantInterface $variant = null): string
    {
        try {
            return $this->callLinks($key, 'getSaveUrl', $variant);
        } catch (RuntimeException) {
            return sprintf('/admin/%s-save/index', $key->value);
        }
    }

    public function addUrl(EntityKey $key, ?EntityVariantInterface $variant = null): string
    {
        if ($variant !== null) {
            return $variant->addRoute();
        }
        return $this->callLinks($key, 'getAddUrl');
    }

    public function deleteUrl(EntityKey $key, ?EntityVariantInterface $variant = null): string
    {
        if ($key === EntityKey::CONTENT_BLOCK) {
            return ContentBlockLinks::getDeleteRoute();
        }
        return $this->callLinks($key, 'DELETE');
    }

    public function confirmDeletionUrl(EntityKey $key, ?EntityVariantInterface $variant = null, ?string $id = null): string
    {
        if ($key === EntityKey::CONTENT_BLOCK && $variant instanceof BlockType && $id !== null) {
            return ContentBlockLinks::getConfirmRedirectRoute($variant, $id);
        }
        return $this->callLinks($key, 'CONFIRM_DELETION');
    }

    public function cancelDeletionUrl(EntityKey $key, ?EntityVariantInterface $variant = null, ?string $id = null): string
    {
        if ($key === EntityKey::CONTENT_BLOCK && $variant instanceof BlockType) {
            return ContentBlockLinks::getCancelRoute($variant, $id ?? '');
        }
        return $this->callLinks($key, 'CANCEL_DELETION');
    }

    private function crud(EntityKey $key, ?EntityVariantInterface $variant = null): EntityCrudConfig
    {
        return $this->meta->get($key, $variant)->crud
            ?? throw new RuntimeException(sprintf('No crud config for %s', $key->name));
    }

    private function callLinks(EntityKey $key, string $method, mixed ...$args): string
    {
        $enumClass = $this->crud($key)->linksEnumClass;

        if (method_exists($enumClass, $method)) {
            return $enumClass::$method(...$args);
        }

        if (defined($enumClass . '::' . $method)) {
            $case = constant($enumClass . '::' . $method);
            return $case instanceof UnitEnum ? $case->value : $case;
        }

        throw new RuntimeException(sprintf('Route "%s" not found in %s', $method, $enumClass));
    }
}