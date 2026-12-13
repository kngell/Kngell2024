<?php

declare(strict_types=1);

final class StockEventPageController extends Controller
{
    public function __construct(
        FormCreatorService $frm,
        // private readonly StockEventService $stockEventService,
        private readonly WarehouseService $service,
        // private readonly HtmlSectionPresentationService $presentation,
        private StockEventFormFactoryRegistry $formFactoryRegistry,
        private readonly WarehouseModel $model,
    ) {
        $this->frm = $frm;
        $this->layout(NavbarType::ADMIN);
    }

    public function add(string $type): string
    {
        $eventType = $this->eventType($type);
        $this->pageTitle($eventType->titleForNew());

        $action = $eventType->saveRoute();
        [$values, $errors, $files] = $this->getFlashData($action);

        $values['stock_event_type'] ??= $eventType->value;

        $decorated = $this->decorate(FormDecorator::class, $this, [
            'action' => $action,
            'factory' => $this->app->get(
                $this->formFactoryRegistry->forType($eventType),
            ),
            'formValues' => $values,
            'formErrors' => $errors,
            'files' => $files,
        ]);

        return $this->render($eventType->getView(), $decorated->page());
    }

    public function edit(string $type, string $id): string|Response
    {
        // $result = $this->model->insert(
        //     ['id' => 2, 'name' => 'Test Warehouse', 'code' => 'TEST-' . uniqid()],
        //     ['returning' => 'id'],
        // );
        // dd($result->asClass());
        $idw = 2;
        $response = $this->service->get("warehouse:{$idw}");
        $id = $response->getWarehouseId();
        dd($id);
        $response = $this->service->get("event:edit:{$id}");
        if (!$response instanceof StockEventResponse || $response->getEntity() === null) {
            throw new StockEventNotFoundException("Stock event {$id} not found");
        }

        $event = $response->getEntity();
        $eventType = $event->getStockEventType();

        if ($eventType->value !== $type) {
            return $this->redirect($eventType->editRoute($id));
        }

        $this->pageTitle($eventType->titleForEdit());

        $action = $eventType->saveRoute();
        [$flashValues, $errors, $files] = $this->getFlashData($action);
        $values = !empty($flashValues) ? $flashValues : $event;

        $decorated = $this->decorate(FormDecorator::class, $this, [
            'action' => $action,
            'factory' => $this->app->get(
                $this->formFactoryRegistry->forType($eventType),
            ),
            'formValues' => $values,
            'formErrors' => $errors,
            'files' => $files,
        ]);

        return $this->render($eventType->getView(), $decorated->page());
    }

    private function eventType(string $type): StockEventType
    {
        return StockEventType::tryFrom($type)
            ?? throw new InvalidArgumentException("Unknown stock event type: {$type}");
    }
}