<?php

declare(strict_types=1);

final class FormSectionHeader implements StandAloneComponentInterface
{
    private ?FormSectionHeaderConfig $config = null;

    public function __construct(private HtmlBuilder $builder, private IconBuilder $iconBuilder)
    {
    }

    public function add(
        string $title = 'Form Section',
        ?string $subtitle = null,
        array $headerClass = ['form-section__header'],
        array $headerClassTitle = ['form-section__header-title'],
        array $headerClassDescr = ['form-section__header-descr'],
        null|string|IconConfig $icon = null,
        bool $showRequired = true,
        string $tag = 'div',
    ): self {
        $this->config = new FormSectionHeaderConfig(
            title: $title,
            subtitle: $subtitle,
            headerClass: $headerClass,
            headerClassTitle: $headerClassTitle,
            headerClassDescr: $headerClassDescr,
            icon: $icon,
            showRequired: $showRequired,
            tag: $tag,
        );
        return $this;
    }

    public function addConfig(
        FormSectionHeaderConfig $config,
    ): self {
        $this->config = $config;
        return $this;
    }

    public function build(mixed $params = null): null|array|AbstractHtmlComponent
    {
        try {
            $config = $this->config ?? new FormSectionHeaderConfig();
            $html = $this->builder;

            $subtitleComp = null;
            if ($config->subtitle !== null) {
                $subtitleComp = $html->tag('p')
                    ->class(...$config->headerClassDescr)
                    ->content($config->subtitle);
            }

            return $html->tag($config->tag)
                ->class(...$config->headerClass)
                ->add(
                    $html->div()->class(...$config->headerClassTitle)->add(
                        $this->headerLeft($config),
                        $this->headerRight($config),
                    ),
                    $subtitleComp,
                );
        } finally {
            $this->config = null;
        }
    }

    private function headerLeft(FormSectionHeaderConfig $config): AbstractHtmlComponent
    {
        $html = $this->builder;
        $icon = $config->icon;
        $iconComponent = $icon instanceof IconConfig
            ? $this->iconBuilder->createFromConfig($icon)
            : $this->iconBuilder->createIcon($icon ?? 'icon-edit2', 'Edit', ['edit']);

        return $html->tag('div')->class('title')->add(
            $html->tag('div')->class('title__icon-container')->add($iconComponent),
            $html->tag('h6')->class('title__text')->content($config->title),
        );
    }

    private function headerRight(FormSectionHeaderConfig $config): ?AbstractHtmlComponent
    {
        if (!$config->showRequired) {
            return null;
        }
        return $this->builder->tag('span')->class('badge')->content('Required');
    }
}