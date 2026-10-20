<?php

declare(strict_types=1);

class FooterAboutDeleteController extends AbstractDeleteController
{
    public function __construct(
        FooterAboutDeleteService $deleteService,
        DeleteWorkflowService $deleteWorkflow,
    ) {
        parent::__construct($deleteWorkflow, $deleteService);
    }

    protected function getLabel(): string
    {
        return DeletionLabel::FOOTER_ABOUT->value;
    }

    protected function resolveRedirectUrl(): string
    {
        return '/admin/footer-page/index';
    }
}
