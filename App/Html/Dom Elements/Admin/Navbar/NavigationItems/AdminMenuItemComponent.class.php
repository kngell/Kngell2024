<?php

declare(strict_types=1);

class AdminMenuItemComponent implements MenuItemComponentInterface
{
    private FieldIdGenerator $idGenerator;

    public function __construct(
        private HtmlBuilder $builder,
        private IconBuilder $iconBuilder,
        private NavigationConfigParser $configParser,
        private string $currentPath,
        ?FieldIdGenerator $idGenerator = null,
    ) {
        $this->currentPath = $this->normalizePath($currentPath);
        $this->idGenerator = $idGenerator ?? new FieldIdGenerator();
    }

    public function getRegularItem(NavigationItem $item, array $liClasses, array $linkClasses): AbstractHtmlComponent
    {
        $isActive = $this->isActivePath($item->link);
        $activeClasses = $isActive ? ['active'] : [];

        $link = $this->builder->tag('a')
            ->href($item->link)
            ->class(...array_merge($linkClasses, $activeClasses))
            ->role('menuitem')
            ->aria('current', $isActive ? 'page' : 'false')
            ->add(
                $this->iconBuilder->createIcon(
                    $item->icon->name,
                    $item->icon->aria,
                    $item->icon->classes,
                ),
                $this->builder->tag('span')->content($item->name),
            );

        return $this->builder->tag('li')
            ->class(...array_merge($liClasses, $activeClasses))
            ->role('none')
            ->add($link);
    }

    public function getDropdownItem(NavigationItem $item, int $level = 1): array|AbstractHtmlComponent
    {
        $dropdownId = $this->generateDropdownId($item);
        $buttonId = $this->generateButtonId($item);
        $isNested = $level > 1;
        $levelClass = $isNested ? "menu-list__item--level-{$level}" : null;
        $menuClass = $isNested ? "menu-list__item--dropdown-menu--level-{$level}" : null;

        $buttonClasses = ['menu-list__item--dropdown-button'];
        if ($isNested) {
            $buttonClasses[] = 'menu-list__item--dropdown-button--level-' . $level;
        }
        $button = $this->builder->button()
            ->class(...$buttonClasses)
            ->ariaLabel("{$item->name} menu")
            ->aria('haspopup', 'true')
            ->aria('expanded', 'false')
            ->aria('controls', $dropdownId)
            ->id($buttonId)
            ->attr('data-level', (string) $level)
            ->add(
                $this->iconBuilder->createIcon(
                    $item->iconLeft->name,
                    $item->iconLeft->aria,
                    $item->iconLeft->classes,
                ),
                $this->builder->tag('span')->content($item->name),
                $this->iconBuilder->createIcon(
                    $item->iconRight->name,
                    $item->iconRight->aria,
                    $item->iconRight->classes,
                ),
            );

        // Detect mixed (regular + dropdown) for consistent styling
        $hasNestedDropdown = false;
        foreach ($item->dropdownItems as $v) {
            if (is_array($v) && ($v['type'] ?? '') === 'dropdown') {
                $hasNestedDropdown = true;
                break;
            }
        }

        $dropdownItems = [];
        foreach ($item->dropdownItems as $dropdownName => $dropdownLink) {
            if (is_array($dropdownLink)) {
                $nestedConfig = [$dropdownName => $dropdownLink];
                $nestedItems = $this->configParser->parse($nestedConfig);

                foreach ($nestedItems as $nestedItem) {
                    if ($nestedItem->type === 'dropdown') {
                        $dropdownItems[] = $this->getDropdownItem($nestedItem, $level + 1);
                    } else {
                        // For mixed dropdown (regular + dropdown) ensure consistent level styling
                        $nestedLevel = $level + 1;
                        $linkClasses = ['dropdown-list__item--link', 'dropdown-list__item--link--level-' . $nestedLevel];
                        $liClasses = ['dropdown-list__item', 'dropdown-list__item--level-' . $nestedLevel];
                        if ($isNested) {
                            $liClasses[] = 'dropdown-list__item--nested';
                        }
                        $dropdownItems[] = $this->getRegularItem(
                            $nestedItem,
                            $liClasses,
                            $linkClasses,
                        );
                    }
                }
                continue;
            }

            $isActive = $this->isActivePath($dropdownLink);

            // For mixed dropdown (regular string + dropdown), use level-aware classes for consistency
            $liClasses = ['dropdown-list__item'];
            $linkClasses = ['dropdown-list__item--link'];
            if ($hasNestedDropdown) {
                $liClasses[] = 'dropdown-list__item--level-' . ($level + 1);
                $linkClasses[] = 'dropdown-list__item--link--level-' . ($level + 1);
            }
            $dropdownItems[] = $this->builder->tag('li')
                ->class(...array_merge($liClasses, $isActive ? ['active'] : []))
                ->role('none')
                ->add(
                    $this->builder->tag('a')
                        ->href($dropdownLink)
                        ->class(...array_merge($linkClasses, $isActive ? ['active'] : []))
                        ->role('menuitem')
                        ->aria('current', $isActive ? 'page' : 'false')
                        ->content($dropdownName),
                );
        }

        // Support unlimited nesting: active state bubbles from any descendant
        $hasActiveChild = $this->hasActiveDescendant($item);

        $menuClasses = ['menu-list__item--dropdown-menu'];
        if ($menuClass !== null) {
            $menuClasses[] = $menuClass;
        }
        if ($isNested) {
            $menuClasses[] = 'menu-list__item--dropdown-menu--popup';
        }
        $dropdownMenu = $this->builder->tag('ul')
            ->id($dropdownId)
            ->class(...$menuClasses)
            ->role('menu')
            ->aria('labelledby', $buttonId)
            ->attr('data-level', (string) $level)
            ->add(
                $this->builder->tag('div')
                    ->role('presentation')
                    ->class('dropdown-wrapper')
                    ->add(...$dropdownItems),
            );

        $liClasses = ['menu-list__item'];
        if ($levelClass !== null) {
            $liClasses[] = $levelClass;
        }
        // Industry standard: persistent active trail - parent stays visually targeted
        if ($isNested) {
            $liClasses[] = 'menu-list__item--popup';
        }
        $ariaExpanded = $hasActiveChild ? 'true' : 'false';

        if ($hasActiveChild) {
            $liClasses[] = 'active';
            $liClasses[] = 'opened';
            $liClasses[] = 'has-active-child';
            // For popup levels, don't auto-open popup on page load - only highlight button
            // Popup visible only on hover/js-popup-opened, so content not covered
        }

        $button->aria('expanded', $ariaExpanded);

        return $this->builder->tag('li')
            ->class(...$liClasses)
            ->role('none')
            ->attr('data-level', (string) $level)
            ->add($button, $dropdownMenu);
    }

    public function buildMenuItems(array $navigationItems): array
    {
        $menuItems = [];

        foreach ($navigationItems as $item) {
            try {
                if ($item->type === 'regular') {
                    $menuItems[] = $this->getRegularItem(
                        $item,
                        ['menu-list__item'],
                        ['menu-list__item--link'],
                    );
                } elseif ($item->type === 'dropdown') {
                    $menuItems[] = $this->getDropdownItem($item);
                }
            } catch (Exception $e) {
                // Skip invalid items but log the error
                error_log("Failed to create menu item '{$item->name}': " . $e->getMessage());
                continue;
            }
        }

        return $menuItems;
    }

    public function loadNavigationItems(string $menuPath): array
    {
        try {
            $config = (new JsonFile($menuPath))->getContentAsArray();
            return $this->configParser->parse($config);
        } catch (Exception $e) {
            throw new InvalidArgumentException('Failed to load navigation config: ' . $e->getMessage(), $e->getCode());
        }
    }

    private function hasActiveDescendant(NavigationItem $item): bool
    {
        foreach ($item->dropdownItems as $name => $link) {
            if (is_array($link)) {
                $nestedItems = $this->configParser->parse([$name => $link]);
                foreach ($nestedItems as $nestedItem) {
                    if ($nestedItem->type === 'regular') {
                        if ($this->isActivePath($nestedItem->link)) {
                            return true;
                        }
                    } elseif ($this->hasActiveDescendant($nestedItem)) {
                        return true;
                    }
                }
            } elseif ($this->isActivePath($link)) {
                return true;
            }
        }
        return false;
    }

    private function generateDropdownId(NavigationItem $item): string
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $item->name));
        $baseId = "dropdown-menu-{$slug}";
        return $this->idGenerator->getUniqueId($baseId);
    }

    private function generateButtonId(NavigationItem $item): string
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $item->name));
        $baseId = "dropdown-button-{$slug}";
        return $this->idGenerator->getUniqueId($baseId);
    }

    private function isActivePath(string $itemPath): bool
    {
        $normalizedItemPath = $this->normalizePath($itemPath);

        if ($normalizedItemPath === $this->currentPath) {
            return true;
        }
        if ($this->currentPath === '' || $this->currentPath === '/') {
            return $normalizedItemPath === '/' || $normalizedItemPath === '';
        }
        if ($normalizedItemPath !== '' &&
            $normalizedItemPath !== '/' &&
            str_starts_with($this->currentPath, $normalizedItemPath . '/')) {
            $remaining = substr($this->currentPath, strlen($normalizedItemPath) + 1);

            return $this->isValidRemainingSegment($remaining);
        }

        return false;
    }

    private function isValidRemainingSegment(string $segment): bool
    {
        return preg_match('/^\d+$/', $segment) ||
               preg_match('/^[a-f0-9\-]{36}$/i', $segment) ||
               preg_match('/^[a-z0-9\-]+$/i', $segment) ||
               preg_match('/^[a-z0-9_]+$/i', $segment);
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);

        // Ensure path starts with /
        if ($path !== '' && !str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        // Remove trailing slash except for root
        if ($path !== '/' && $path !== '') {
            $path = rtrim($path, '/');
        }

        return $path;
    }
}
