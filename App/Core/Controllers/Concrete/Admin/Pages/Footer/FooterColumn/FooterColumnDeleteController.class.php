<?php

declare(strict_types=1);

class FooterColumnDeleteController extends AbstractDeleteController
{
    public function __construct(
        FooterColumnDeleteService $deleteService,
        DeleteWorkflowService $deleteWorkflow,
    ) {
        parent::__construct($deleteWorkflow, $deleteService);
    }

    protected function getLabel(): string
    {
        return DeletionLabel::FOOTER_MENU_COLUMN->value;
    }

    protected function resolveRedirectUrl(): string
    {
        return '/admin/footer-page/index';
    }
}
