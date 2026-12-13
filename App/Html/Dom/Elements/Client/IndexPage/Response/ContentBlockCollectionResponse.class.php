<?php

declare(strict_types=1);

class ContentBlockCollectionResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    private const string DEFAULT_BUTTON_TEXT = 'Shop now';
    private const string DEFAULT_BUTTON_LINK = '#';
    private const SmallBannerTheme DEFAULT_THEME = SmallBannerTheme::LIGHT;

    public function __construct(
        array $image,
        ?ContentBlockShow $entity,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $entity, $isDefault);
    }

    public function getEntity(): ?ContentBlockShow
    {
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return [
            'title' => $this->getTitle(),
            'title_span' => $this->getTitleSpan(),
            'subtitle' => $this->getSubtitle(),
            'description' => $this->getDescription(),
            'class' => $this->getClass(),
            'enum_class' => $this->getEnumClass()?->value,
            'button_text' => $this->getButtonText(),
            'button_link' => $this->getButtonLink(),
            'theme' => $this->getTheme()->value,
            'has_custom_content' => $this->hasCustomContent(),
            'image' => $this->getImage(),
            'image_alt' => $this->getImageAlt(),
        ];
    }

    public function getTitle(bool $custom = true): ?string
    {
        $block = $this->getEntity();
        if ($block === null) {
            return null;
        }

        if ($custom) {
            return $this->show($block, 'title');
        }

        return $this->showRelated($block, 'product', 'name');
    }

    public function getTitleSpan(bool $custom = true): ?string
    {
        $block = $this->getEntity();
        if ($block === null) {
            return null;
        }

        return $custom ? $block->get('title_span') : null;
    }

    public function getSubtitle(bool $custom = true): ?string
    {
        $block = $this->getEntity();
        if ($block === null) {
            return null;
        }

        return $custom ? $block->getSubtitle() : $block->getProduct()?->getShortDescription();
    }

    public function getDescription(bool $custom = true): string
    {
        $block = $this->getEntity();
        if ($block === null) {
            return '';
        }

        return $custom
            ? (string) ($block->get('description') ?? '')
            : (string) ($block->getProduct()?->getDescription() ?? '');
    }

    public function getClass(): ?string
    {
        return $this->getEntity()?->get('position');
    }

    public function getEnumClass(): ?SmallBannerPosition
    {
        $position = $this->getEntity()?->get('position');
        if ($position === null) {
            return null;
        }
        return SmallBannerPosition::tryFrom($position);
    }

    public function getButtonText(): string
    {
        return $this->getEntity()?->getButtonText() ?? self::DEFAULT_BUTTON_TEXT;
    }

    public function getButtonLink(): string
    {
        return $this->getEntity()?->getButtonLink() ?? self::DEFAULT_BUTTON_LINK;
    }

    public function getTheme(): SmallBannerTheme
    {
        $theme = $this->getEntity()?->get('theme') ?? self::DEFAULT_THEME->value;
        return SmallBannerTheme::tryFrom($theme) ?? self::DEFAULT_THEME;
    }

    public function hasCustomContent(): bool
    {
        $block = $this->getEntity();
        if ($block === null) {
            return false;
        }

        return $block->getTitle() !== null
            || $block->getSubtitle() !== null
            || $block->get('description') !== null
            || $block->getButtonText() !== null
            || ($block->get('image')['url'] ?? null) !== null;
    }
}