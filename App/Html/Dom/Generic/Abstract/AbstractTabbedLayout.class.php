<?php

declare(strict_types=1);

abstract class AbstractTabbedLayout
{
    protected array $contentContainerClass = [];
    protected TabConfig $tabConfig;
    protected array $sectionGroups = [];

    public function __construct(?TabConfig $tabConfig = null, array $sectionGroups = [])
    {
        $this->tabConfig = $tabConfig ?? new TabConfig();
        $this->sectionGroups = $sectionGroups;
        if ($tabConfig && $tabConfig->getContentContainerClass()) {
            $this->contentContainerClass = $tabConfig->getContentContainerClass();
        }
    }

    protected function getActiveTabConfig(?TabConfig $config): TabConfig
    {
        if ($config === null) {
            return $this->tabConfig;
        }
        // Ensure active tab is set
        if ($config->getActiveTab() === null && $config->hasTabs()) {
            $firstTab = $config->getTabs()[0] ?? null;
            if ($firstTab) {
                $config->setActiveTab($firstTab->getId());
            }
        }
        return $config;
    }

    protected function buildTabsLayout(TabConfig $activeTabConfig, array $pageSections, HtmlBuilder $builder): array
    {
        // Build SectionGroupManager from provided groups
        $sectionGroupManager = SectionGroupManager::create();
        foreach ($this->sectionGroups as $group) {
            if ($group instanceof SectionGroup) {
                $sectionGroupManager->addGroup($group);
            }
        }

        // If no groups provided, try to build from pageSections keys
        if (empty($this->sectionGroups) && !empty($pageSections)) {
            foreach (array_keys($pageSections) as $key) {
                $sectionGroupManager->addGroup(
                    SectionGroup::create($key)->setSectionKeys([$key])
                );
            }
        }

        return TabComponent::create(
            htmlBuilder: $builder,
            tabConfig: $activeTabConfig,
            sectionGroupManager: $sectionGroupManager,
        )
            ->setSectionComponents($pageSections)
            ->returnAsArray(true)
            ->build() ?? [];
    }

    protected function getSectionElement(string $sectionKey, array $components, array $pageSections): array
    {
        if (empty($components)) {
            return $pageSections;
        }

        // Keep keyed by sectionKey - TabComponent will group via SectionGroupManager
        // Don't group here, just store by sectionKey
        if (!isset($pageSections[$sectionKey])) {
            $pageSections[$sectionKey] = [];
        }

        $flat = ArrayUtils::flatten($components);
        foreach ($flat as $comp) {
            if ($comp instanceof AbstractHtmlComponent) {
                $pageSections[$sectionKey][] = $comp;
            }
        }

        return $pageSections;
    }
}
