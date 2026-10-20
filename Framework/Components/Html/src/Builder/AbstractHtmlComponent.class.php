<?php

declare(strict_types=1);

abstract class AbstractHtmlComponent
{
    use ResettableTrait;
    use HtmlAttributesTrait;
    use AriaAttributesTrait;
    use EventAttributesTrait;
    use FormFieldTrait;
    use TagRendererTrait;
    use ConditionMethodsTrait;

    protected int $level = 0;
    protected ?self $parent = null;
    protected string $tag = '';
    protected null|string|int $content = null;
    protected bool $contentUp = true;
    protected array $formErrors = [];
    protected array $formValues = [];
    protected ?HtmlFormState $htmlState = null;
    protected string $errorMessage = '';

    public function __construct(protected ?TranslatorServiceInterface $translator = null)
    {
        $this->ensureState();
    }

    public function setParent(?self $parent): void
    {
        $this->parent = $parent;
        $this->level = $parent ? $parent->getLevel() + 1 : 0;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function add(self|null ...$htmlelements): static
    {
        return $this;
    }

    public function remove(self $component): static
    {
        return $this;
    }

    public function content(null|string|int $content, bool $contentUp = true): static
    {
        $this->content = $content;
        $this->contentUp = $contentUp;
        return $this;
    }

    public function errorMessage(string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;
        return $this;
    }

    public function getContent(): null|string|int
    {
        return $this->content;
    }

    abstract public function generate(): string;

    public function mergeChildState(AbstractHtmlComponent $child): void
    {
    }

    /**
     * @param null|string|int $content
     *
     * @return static
     */
    public function setContent(null|string|int $content): static
    {
        $this->content = $content;

        return $this;
    }

    protected function initializeWithDependencies(HtmlFormState $state): void
    {
        $this->htmlState = $state;
        $this->formValues = $state->formValues;
        $this->formErrors = $state->formErrors;
    }

    protected function prepareChild(AbstractHtmlComponent $child): void
    {
        if (method_exists($child, 'initializeWithDependencies')) {
            $child->initializeWithDependencies($this->getHtmlState());
        }
    }

    protected function inputClassStyle(string $type = '', bool $isError = false): void
    {
        if ($isError) {
            if (!in_array('is-invalid', $this->class, true)) {
                $this->class[] = 'is-invalid';
            }
        } else {
            $this->class = array_values(
                array_filter($this->class, fn ($c) => $c !== 'is-invalid'),
            );
            $validClass = $this->isValidClass($type);
            if ($validClass !== '') {
                $this->class[] = $validClass;
            }
        }
    }

    protected function trans(string $key, array $parameters = []): string
    {
        return $this->translator ? $this->translator->translate($key, $parameters) : $key;
    }

    protected function findAncestorWithToken(AbstractHtmlComponent $start, string $token): ?AbstractHtmlComponent
    {
        $cur = $start->getParent();
        while ($cur !== null) {
            if (method_exists($cur, 'hasClassToken') && $cur->hasClassToken($token)) {
                return $cur;
            }
            $cur = $cur->getParent();
        }
        // Also check start itself if it is the container
        if (method_exists($start, 'hasClassToken') && $start->hasClassToken($token)) {
            return $start;
        }
        return null;
    }

    protected function findAncestorWithTagInstance(AbstractHtmlComponent $start, string $token): ?AbstractHtmlComponent
    {
        $cur = $start->getParent();
        while ($cur !== null) {
            if ($cur instanceof $token) {
                return $cur;
            }
            $cur = $cur->getParent();
        }
        // Also check start itself if it is the container
        if ($start instanceof $token) {
            return $start;
        }
        return null;
    }

    protected function findDescendantWithToken(AbstractHtmlComponent $root, string $token): ?AbstractHtmlComponent
    {
        if (!property_exists($root, 'children') || !$root->children instanceof CollectionInterface) {
            return null;
        }
        foreach ($root->children as $child) {
            if (method_exists($child, 'hasClassToken') && $child->hasClassToken($token)) {
                return $child;
            }
            if ($child instanceof self) {
                $found = $this->findDescendantWithToken($child, $token);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        return null;
    }

    protected function populateField(): void
    {
        if (!$this->populateValue) {
            return;
        }
        $strErrors = '';
        if (isset($this->name) && $this->name !== '') {
            $strErrors = $this->inputErrors($this->name);
            $this->value = $this->inputValue($this->name, $this->value ?? '');
        }
        $this->errorMessage = $strErrors;
    }

    protected function inputErrors(string $name, string $type = ''): string
    {
        $errorStr = '';
        $isError = false;

        $errors = $this->currentFormErrors();
        if (!empty($errors) && array_key_exists($name, $errors)) {
            foreach ($errors[$name] as $error) {
                $errorStr .= is_array($error) ? implode(', ', $error) : $error;
            }
            $isError = true;
        }

        $this->inputClassStyle($type, $isError);
        return $errorStr;
    }
}