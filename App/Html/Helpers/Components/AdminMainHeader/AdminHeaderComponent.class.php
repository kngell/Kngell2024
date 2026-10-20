<?php

declare(strict_types=1);

final class AdminHeaderComponent implements StandAloneComponentInterface
{
    private const string SECTION_HEADER_KEY = 'adminMainHeader';

    public function __construct(
        private readonly HtmlBuilder $htmlBuilder,
        private readonly AdminHeaderTopFactory $factory,
        private readonly HeaderEditingContext $editing,
        protected string $deleteAction = '',
        protected bool $withFilters = false,
    ) {
    }

    public function build(mixed $params = null): null|array|AbstractHtmlComponent
    {
        $params ??= [];

        /** @var AdminHeaderConfig|null $config */
        $config = $params['headerConfig'] ?? null;
        if ($config === null) {
            return null;
        }

        $config = $this->applyRuntimeOverrides($config);

        $titleBar = $this->factory
            ->createTop($this->htmlBuilder)
            ->withConfig($config)
            ->isEditMode($this->editing->isEditing)
            ->idFieldName($this->editing->idFieldName)
            ->id($this->editing->idValue)
            ->build();

        if ($titleBar === null) {
            return null;
        }

        $children = [$titleBar];

        if ($this->withFilters && $config->searchBoxConfig !== null) {
            $sub = $this->factory
                ->createBottom($this->htmlBuilder)
                ->withConfig($config)
                ->withSearchBoxConfig($config->searchBoxConfig)
                ->build();

            if ($sub !== null) {
                $children[] = $sub;
            }
        }

        return [
            self::SECTION_HEADER_KEY => $this->htmlBuilder
                ->div()
                ->class(...$this->resolveWrapperClass($config))
                ->add(...$children)
                ->generate(),
        ];
    }

    /** @return string[] */
    private function resolveWrapperClass(AdminHeaderConfig $config): array
    {
        return $config->headerClass !== []
            ? $config->headerClass
            : ['section-header'];
    }

    private function applyRuntimeOverrides(AdminHeaderConfig $config): AdminHeaderConfig
    {
        if ($this->deleteAction === '' || $config->primaryActions === []) {
            return $config;
        }

        $actions = $config->primaryActions;
        $actions[0] = $actions[0]->withAction($this->deleteAction);

        return $config->with(['primaryActions' => $actions]);
    }
}