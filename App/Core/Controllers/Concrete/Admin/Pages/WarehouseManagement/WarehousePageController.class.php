<?php

declare(strict_types=1);

class WarehousePageController extends Controller
{
    public function __construct(
        FormCreatorService $frm,
        private WarehouseModel $md,
        private WarehouseFormConfigFactory $formFactory,
    ) {
        $this->frm = $frm;
        $this->layout(NavbarType::ADMIN);
    }

    public function add(): string|Response
    {
        $this->pageTitle('Warehouse');

        $decorator = $this->decorate(
            FormDecorator::class,
            $this,
            [
                'action' => WarehouseLinks::SAVE->value,
                'factory' => $this->formFactory,
            ],
        );

        return $this->render('/main_form', $decorator->page());
    }

    public function edit(#[Alias(['public_id', 'id'])]string $id): string|Response
    {
        $this->pageTitle('Edit Warehouse');
        $action = WarehouseLinks::SAVE->value;

        list($values, $errors, $files) = $this->getFlashData($action);

        if (empty($values)) {
            $values = $this->md->getById($id)?->asClass();
        }
        if ($values === null) {
            $this->flash->add('Warehouse data does not exists into the database', MessageType::INFO);
            return $this->redirect('/admin/warehouse-page/add');
        }

        $decorator = $this->decorate(FormDecorator::class, $this, [
            'action' => $action,
            'formValues' => $values ?? [],
            'formErrors' => $errors,
            'files' => $files,
            'factory' => $this->formFactory,
        ]);
        return $this->render('/main_form', $decorator->page());
    }
}
