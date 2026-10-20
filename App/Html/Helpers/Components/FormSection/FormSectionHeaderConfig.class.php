<?php

declare(strict_types=1);

final class FormSectionHeaderConfig
{
    public function __construct(
        public string $title = 'Form Section',
        public ?string $subtitle = null,
        public array $headerClass = ['form-section__header'],
        public array $headerClassTitle = ['form-section__header-title'],
        public array $headerClassDescr = ['form-section__header-descr'],
        public null|string|IconConfig $icon = null,
        public bool $showRequired = true,
        public string $tag = 'div',
    ) {
    }

    /**
     * @param string $title
     *
     * @return FormSectionHeaderConfig
     */
    public function setTitle(string $title): FormSectionHeaderConfig
    {
        $this->title = $title;

        return $this;
    }

    /**
     * @param null|string $subtitle
     *
     * @return FormSectionHeaderConfig
     */
    public function setSubtitle(?string $subtitle): FormSectionHeaderConfig
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    /**
     * @param array $headerClass
     *
     * @return FormSectionHeaderConfig
     */
    public function setHeaderClass(array $headerClass): FormSectionHeaderConfig
    {
        $this->headerClass = $headerClass;

        return $this;
    }

    /**
     * @param array $headerClassTitle
     *
     * @return FormSectionHeaderConfig
     */
    public function setHeaderClassTitle(array $headerClassTitle): FormSectionHeaderConfig
    {
        $this->headerClassTitle = $headerClassTitle;

        return $this;
    }

    /**
     * @param array $headerClassDescr
     *
     * @return FormSectionHeaderConfig
     */
    public function setHeaderClassDescr(array $headerClassDescr): FormSectionHeaderConfig
    {
        $this->headerClassDescr = $headerClassDescr;

        return $this;
    }

    /**
     * @param null|string|IconConfig $icon
     *
     * @return FormSectionHeaderConfig
     */
    public function setIcon(null|string|IconConfig $icon): FormSectionHeaderConfig
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * @param bool $showRequired
     *
     * @return FormSectionHeaderConfig
     */
    public function setShowRequired(bool $showRequired): FormSectionHeaderConfig
    {
        $this->showRequired = $showRequired;

        return $this;
    }

    /**
     * @param string $tag
     *
     * @return FormSectionHeaderConfig
     */
    public function setTag(string $tag): FormSectionHeaderConfig
    {
        $this->tag = $tag;

        return $this;
    }

    public static function create(
        string $title = 'Form Section',
        ?string $subtitle = null,
        array $headerClass = ['form-section__header'],
        array $headerClassTitle = ['form-section__header-title'],
        array $headerClassDescr = ['form-section__header-descr'],
        null|string|IconConfig $icon = null,
        bool $showRequired = true,
        string $tag = 'div',
    ) {
        return new self(
            title: $title,
            subtitle: $subtitle,
            headerClass: $headerClass,
            headerClassTitle: $headerClassTitle,
            headerClassDescr: $headerClassDescr,
            icon: $icon,
            showRequired: $showRequired,
            tag: $tag,
        );
    }
}