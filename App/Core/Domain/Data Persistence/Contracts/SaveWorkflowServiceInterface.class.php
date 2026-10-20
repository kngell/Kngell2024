<?php

declare(strict_types=1);

interface SaveWorkflowServiceInterface
{
    public function handle(
        Request $request,
        SaveServiceInterface $saveService,
        array $data = [],
    ): SaveResult;
}
