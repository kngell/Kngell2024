<?php

declare(strict_types=1);

final class StockEventPageController extends Controller
{
    public function __construct(
        FormCreatorService $frm,
        private StockEventService $service,
        private StockEventFormFactoryRegistry $formFactoryRegistry,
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
        $response = $this->service->getForPage("event:edit:{$id}");
        if (!$response instanceof StockEventResponse || $response->getEntity() === null) {
            throw new StockEventNotFoundException("Stock event {$id} not found");
        }

        $event = $response->getEntity();
        $eventType = $event->getStockEventType();

        // Canonicalise the URL: if the URL type doesn't match the DB
        // type, redirect to the correct edit URL.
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