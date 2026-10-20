<?php

declare(strict_types=1);

class CustomSelectElement extends AbstractHtmlComponent
{
    use CompositeChildrenTrait;

    public function __construct()
    {
        parent::__construct();
        $this->tag = 'div';
        $this->initCollection();
    }

    public function liOption(string $key = '', mixed $value = null): static
    {
        $this->add(new SelectOption($key, $value, 'li'));
        return $this;
    }

    public function generate(): string
    {
        $customElts = [];
        $customElts[] = $this->getTagAttributes(
            get_object_vars($this),
            $this->tag,
        );
        foreach ($this->children as $child) {
            $this->prepareChild($child);
            $customElts[] = $child->generate();
        }
        $customElts[] = '</';
        $customElts[] = $this->tag;
        $customElts[] = '>';

        return implode('', $customElts);
    }
}