<?php

declare(strict_types=1);

final class PagesController extends Controller
{
    use ResolvesEntityContextTrait;
    use HandlesControllerErrorsTrait;

    public function __construct(
        FormCreatorService $frm,
        private readonly EntityServiceFactory $entityFactory,
        private readonly EntityMetaRegistry $metaRegistry,
        private readonly EntityRoutes $entityRoutes,
    ) {
        $this->frm = $frm;
        $this->layout(NavbarType::ADMIN);
    }

    public function add(): string|Response
    {
        try {
            $this->autoDetectAndSetEntity();
            $this->pageTitle('Add ' . $this->currentMeta->displayName);

            $decorator = $this->decorate(FormDecorator::class, $this, [
                'action' => $this->saveAction(),
                'factory' => $this->formFactory(),
            ]);

            return $this->render($this->template(), $decorator->page());
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'add',
                rewritePhrases: ['No CRUD config', 'No formFactory', 'Unknown entity'],
            );
        }
    }

    public function edit(#[Alias(['public_id', 'id', 'cat_id', 'pdt_id'])] string $id): string|Response
    {
        try {
            $this->autoDetectAndSetEntity();
            $this->pageTitle('Edit ' . $this->currentMeta->displayName);

            $action = $this->saveAction();
            [$values, $errors, $files] = $this->getFlashData($action);

            if (empty($values)) {
                $values = $this->record($id);
            }

            if (empty($values)) {
                $this->getFlash()->add(
                    sprintf('%s no longer available', $this->currentMeta->displayName),
                    MessageType::WARNING,
                );
                return $this->redirect($this->entityRoutes->listUrl($this->currentEntityKey));
            }

            $decorator = $this->decorate(FormDecorator::class, $this, [
                'action' => $action,
                'formValues' => $values,
                'formErrors' => $errors,
                'files' => $files,
                'factory' => $this->formFactory(),
            ]);

            return $this->render($this->template(), $decorator->page());
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'edit',
                rewritePhrases: ['No CRUD config', 'No formFactory', 'Unknown entity'],
            );
        }
    }

    private function template(): string
    {
        return $this->currentMeta->form?->template ?? '/components/main_form';
    }

    private function saveAction(): string
    {
        return $this->entityRoutes->saveUrl($this->currentEntityKey);
    }

    private function formFactory(): AbstractFormConfigFactory
    {
        return $this->entityFactory->createFormFactory($this->currentEntityKey->value);
    }

    private function record(string $id): mixed
    {
        $crud = $this->currentMeta->crud;
        if ($crud === null || $crud->modelClass === null) {
            return null;
        }

        $model = $this->app->get($crud->modelClass);

        if (ctype_digit($id)) {
            if ($record = $model->getById((int) $id)?->asClass()) {
                return $record;
            }
        }

        if (method_exists($model, 'getByUuid')) {
            return $model->getByUuid($id)?->asClass();
        }

        return $model->getById($id)?->asClass();
    }
}
