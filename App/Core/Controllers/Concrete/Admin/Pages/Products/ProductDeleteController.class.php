<?php

declare(strict_types=1);

class ProductDeleteController extends AbstractDeleteController
{
    public function __construct(
        ProductDeleteService $deleteService,
        DeleteWorkflowService $deleteWorkflow,
    ) {
        parent::__construct($deleteWorkflow, $deleteService);
    }

    protected function getLabel(): string
    {
        return DeletionLabel::PRODUCT->value;
    }

    protected function resolveRedirectUrl(): string
    {
        return '/admin/admin/product-list';
    }
}
