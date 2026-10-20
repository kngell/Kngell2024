<?php

declare(strict_types=1);
/**
 * @property CollectionInterface $children
 */
trait CompositeChildrenTrait
{
    protected CollectionInterface $children;
    /**
     * @return ArrayObject<int, AbstractHtmlComponent>|array<int, AbstractHtmlComponent>|object
     */
    // NOTE: adjust the type hint to whatever $this->children actually is in your base class.
    // The trait assumes a property named $children exists and supports add()/removeByValue().

    public function add(AbstractHtmlComponent|null ...$formElements): static
    {
        /** @var AbstractHtmlComponent|null $formElement */
        foreach ($formElements as $formElement) {
            if ($formElement !== null) {
                $this->children->add($formElement);
                $formElement->setParent($this);
            }
        }
        return $this;
    }

    public function remove(AbstractHtmlComponent $component): static
    {
        $this->children->removeByValue($component);
        $component->setParent(null);
        return $this;
    }

    public function isComposite(): bool
    {
        return true;
    }

    public function hasChildren(): bool
    {
        return isset($this->children) && !$this->children->isEmpty();
    }

    /**
     * @return CollectionInterface
     */
    public function getChildren(): CollectionInterface
    {
        return $this->children;
    }

    private function initCollection(): void
    {
        if (!isset($this->children)) {
            $this->children = new Collection();
        }
    }
}