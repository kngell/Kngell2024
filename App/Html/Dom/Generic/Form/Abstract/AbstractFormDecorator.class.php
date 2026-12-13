<?php

declare(strict_types=1);

abstract class AbstractFormDecorator extends AbstractHtmlDecorator
{
    protected const array HEADER_BTN_CONFIG = [];
    protected const array BREADCRUMBS_LINKS = [];

    protected ?AbstractFormConfigFactory $factory = null;
    protected ?ModalFormBuilderInterface $modalBuilder = null;
    protected ?FormConfig $formConfig = null;
    protected ?AdminHeaderComponent $headerComponent = null;
    protected string $action = '';
    protected string $deleteAction = '';
    protected ?string $cancelUrl = null;
    protected ?string $blockType = null;
    protected array|Entity $formValues = [];
    protected array $formErrors = [];
    protected array $files = [];
    protected bool $withFilters = false;

    public function __construct(
        private readonly AdminHeaderTopFactory $adminHeaderFactory,
        private readonly HeaderEditingContextFactory $editingContextFactory,
        PageComponentInterface|null $controller = null,
    ) {
        parent::__construct($controller);
    }

    public function page(): array
    {
        $target = $this->getTarget();
        $this->beforeRender();

        if ($this->factory !== null) {
            $this->formConfig = $this->factory->createFormConfig();
            $target->getForm()->setFormConfig($this->formConfig);
        }
        $formHtml = $target->form(
            $this->action,
            $this->formValues,
            $this->formErrors,
            $this->files,
        );

        if ($this->modalBuilder !== null) {
            $modalHtml = $this->modalBuilder->build(
                $this->action,
                $formHtml,
                $this->formConfig,
            );
            $identifier = $this->modalBuilder->getIdentier();
            return parent::page() + [
                $identifier => $modalHtml,
            ];
        }

        $formHtml = $this->afterRender($formHtml);

        $page = [];
        if ($this->formConfig !== null && $this->formConfig->shouldShowFormHeader()) {
            $page = $this->buildHeaderSection($target);
        }

        $assets = $this->formConfig->getAssets();
        if (!empty($assets)) {
            $assets = [GlobalKeys::ASSET_KEY->value => $assets];
        }

        return parent::page() + $page + $assets + [$this->getDisplayKey() ?? 'mainForm' => $formHtml];
    }

    protected function buildHeaderSection(Controller $target): array
    {
        $editingContext = $this->editingContextFactory->fromFormValues($this->formValues);

        return (new AdminHeaderComponent(
            htmlBuilder:  $target->getBuilder(),
            factory: $this->adminHeaderFactory,
            editing: $editingContext,
            deleteAction:$this->deleteAction,
            withFilters:  $this->withFilters,
        ))->build([
            'headerConfig' => $this->getHeaderConfig(),
        ]) ?? [];
    }

    abstract protected function getDisplayKey(): ?string;

    protected function getHeaderConfig(): ?AdminHeaderConfig
    {
        return null;
    }

    protected function beforeRender(): void
    {
    }

    protected function afterRender(string $formHtml): string
    {
        return $formHtml;
    }

    protected function formConfig(): ?FormConfig
    {
        return null;
    }

    protected function searchPlaceholder(): ?string
    {
        return null;
    }
}