<?php

declare(strict_types=1);

class FooterLinkDeleteController extends AbstractDeleteController
{
    public function __construct(
        FooterLinkDeleteService $deleteService,
        DeleteWorkflowService $deleteWorkflow,
    ) {
        parent::__construct($deleteWorkflow, $deleteService);
    }

    protected function getLabel(): string
    {
        return DeletionLabel::FOOTER_MENU_LINK->value;
    }

    protected function resolveRedirectUrl(): string
    {
        return '/admin/footer-page/index';
    }
}
