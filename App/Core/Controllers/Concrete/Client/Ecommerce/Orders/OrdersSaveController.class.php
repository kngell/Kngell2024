<?php

declare(strict_types=1);

class OrdersSaveController extends AbstractBaseSaveController
{
    public function __construct(
        OrdersSaveService $saveService,
        SaveWorflowService $saveWorkflow,
        FormCreatorService $frm,
    ) {
        parent::__construct($saveService, $saveWorkflow, $frm);
    }

    protected function getEntitySpecificPageTitle(): string
    {
        return 'Category Section';
    }
}