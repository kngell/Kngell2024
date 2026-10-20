<?php

declare(strict_types=1);

class WarehouseSaveController extends AbstractBaseSaveController
{
    public function __construct(
        WarehouseSaveService $saveService,
        SaveWorkflowService $saveWorkflow,
        FormCreatorService $frm,
    ) {
        parent::__construct($saveService, $saveWorkflow, $frm);
    }

    protected function getEntitySpecificPageTitle(): string
    {
        return 'Warehouse Management';
    }
}