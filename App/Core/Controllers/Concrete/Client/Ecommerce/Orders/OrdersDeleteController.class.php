<?php

declare(strict_types=1);

class OrdersDeleteController extends AbstractDeleteController
{
    public function __construct(
        OrdersDeleteService $deleteService,
        DeleteWorkflowService $deleteWorkflow,
    ) {
        parent::__construct($deleteWorkflow, $deleteService);
    }

    protected function getLabel(): string
    {
        return DeletionLabel::ORDERS->value;
    }

    protected function resolveRedirectUrl(): string
    {
        return '/admin/orders-list/index';
    }
}