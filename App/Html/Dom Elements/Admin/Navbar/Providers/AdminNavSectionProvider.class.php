<?php

declare(strict_types=1);

class AdminNavSectionProvider extends AbstractSectionProvider
{
    public function __construct(
        IconBuilder $iconBuilder,
        ContainerInterface $container,
        private Request $request,
        private NavigationConfigParser $config,
        private ?FieldIdGenerator $idGenerator = null,
    ) {
        parent::__construct($iconBuilder, $container);
        $this->idGenerator ??= new FieldIdGenerator();
    }

    public function registerSections(HtmlBuilder $html, ?HtmlSectionManagerInterface $manager = null): void
    {
        $sections = [
            'admin_nav_section' => new AsideNavigationSection(
                $html,
                $this->iconBuilder,
                new AdminMenuItemComponent(
                    $html,
                    $this->iconBuilder,
                    $this->config,
                    $this->request->getPathFromUri(),
                    $this->idGenerator,
                ),
            ),
        ];

        $registeredKeys = [];
        $this->register($manager, $sections, $registeredKeys);
    }
}
