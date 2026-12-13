<?php

declare(strict_types=1);

class ContentBlockResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    public function __construct(
        array $image,
        ?ContentBlock $contentBlock,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $contentBlock, $isDefault);
    }

    public function getEntity(): ?ContentBlock
    {
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return [
            'title' => $this->getTitle(),
            'description' => $this->getDescription(),
            'title_intro' => $this->getTitleIntro(),
            'title_span' => $this->getSpanTitle(),
            'cta_text' => $this->getCtaText(),
            'image_alt' => $this->getImageAlt(),
            'image' => $this->getImage(),
        ];
    }

    public function getTitle(): ?string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return null;
        }
        return $this->show($entity, 'title');
    }

    public function getDescription(): ?string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return null;
        }
        return $this->show($entity, 'subtitle');
    }

    public function getTitleIntro(): ?string
    {
        return $this->getEntity()?->get('title_intro');
    }

    public function getSpanTitle(): ?string
    {
        return $this->getEntity()?->get('title_span');
    }

    public function getCtaText(): ?string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return null;
        }
        return $this->show($entity, 'button_text');
    }

    #[Override]
    public function getImageAlt(): ?string
    {
        $image = $this->getEntity()?->get('image');
        return $image['alt'] ?? null;
    }
}