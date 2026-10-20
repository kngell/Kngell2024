<?php

declare(strict_types=1);

abstract class AbstractHtmlElement extends AbstractHtmlComponent
{
    use CompositeChildrenTrait;

    protected bool $includeToken = true;

    public function __construct(
        protected ?TokenInterface $token = null,
        ?TranslatorServiceInterface $translator = null,
    ) {
        parent::__construct($translator);
        $this->initCollection();
    }

    public function generate(): string
    {
        $results = [];

        /** @var AbstractHtmlComponent $child */
        foreach ($this->children as $child) {
            if ($child->shouldClearContent()) {
                $child->setContent('');
            }
            if ($child instanceof SelectElement) {
                $stop = true;
            }
            $this->prepareChild($child);
            if ($child instanceof AbstractInput || $child instanceof SelectElement || $child instanceof TextAreaElement || $child instanceof CustomSelectElement) {
                $child->populateField();
            }

            $results[] = $child->generate();

            $this->mergeChildState($child);

            if ($child->hasErrorMessage()) {
                $this->handleErrorMessage($child);
            }
        }

        [$begin, $end] = $this->getContentContext();

        if ($this->hasErrorMessage()) {
            // For input-field / input-box, leave error for parent's handleErrorMessage
            $isInput = $this instanceof AbstractInput || $this instanceof SelectElement || $this instanceof TextAreaElement || $this instanceof CustomSelectElement;
            $inField = $isInput && $this->findAncestorWithToken($this, 'input-field') !== null;
            $inBox = $isInput && $this->findAncestorWithToken($this, 'input-box') !== null;
            if ($inField || $inBox) {
                // Keep errorMessage for parent's handleErrorMessage
            } elseif ($this->hasInputBoxContainer()) {
                $results[] = $this->errorMessage;
                $this->errorMessage = '';
            } elseif ($this->parent !== null) {
                $this->parent->errorMessage($this->errorMessage);
                $this->parent->class('is-error');
                $this->errorMessage = '';
            }
        }

        $inner = $this->contentUp
            ? ($this->content ?? '') . implode('', $results)
            : implode('', $results) . ($this->content ?? '');

        return $begin . $this->frmName() . $inner . $end;
    }

    // ────────────────────────────────────────────────────────────────
    //  Tag Rendering
    // ────────────────────────────────────────────────────────────────

    protected function tagContentContext(string $tag, string $children): string
    {
        if (isset($this->content)) {
            return $this->contentUp
                ? $tag . $this->content . $children
                : $tag . $children . $this->content;
        }
        return $tag . $children;
    }

    protected function begin(): string
    {
        $properties = get_object_vars($this);

        if ($this instanceof HtmlAttributeProviderInterface) {
            $properties = array_merge($properties, $this->getProperties());
        }

        $tag = $this->getTagAttributes($properties, $this->tag);

        if ($this->tag === 'form' && $this->includeToken) {
            $tag .= $this->csrftoken();
        }

        return $tag;
    }

    protected function end(): string
    {
        if (empty($this->tag)) {
            return '';
        }
        if (in_array(strtolower($this->tag), self::VOID_TAGS, true)) {
            return '';
        }
        return "</{$this->tag}>";
    }

    // ────────────────────────────────────────────────────────────────
    //  Private Helpers
    // ────────────────────────────────────────────────────────────────

    private function handleErrorMessage(AbstractHtmlComponent $child): void
    {
        if (!($child instanceof AbstractInput || $child instanceof SelectElement || $child instanceof TextAreaElement || $child instanceof CustomSelectElement)) {
            return;
        }
        if ($child instanceof HiddenType) {
            return;
        }

        $error = $child->getErrorMessage();
        if ($error === '') {
            return;
        }

        $fieldContainer = $this->findAncestorWithToken($child, 'input-field');
        if ($fieldContainer !== null) {
            $fieldContainer->class('is-error');
            $footer = $this->findDescendantWithToken($fieldContainer, 'input-field__footer');
            if ($footer !== null) {
                $errorSpan = $this->findDescendantWithToken($footer, 'input-field__error');
                if ($errorSpan !== null) {
                    $errorSpan->content($error);
                } else {
                    $footer->add(new HtmlBlockElement($error));
                }
            } else {
                $fieldContainer->errorMessage($error);
            }
            $child->errorMessage('');
            return;
        }

        $box = $this->findAncestorWithToken($child, 'input-box');
        if ($box !== null) {
            $box->class('is-error');
            $box->errorMessage($error);
            $child->errorMessage('');
            return;
        }
        $parent = $child->getParent();
        if ($parent === null) {
            return;
        }
        if (
            !$parent->hasInputBoxContainer()
            && !(method_exists($parent, 'hasClassToken') && $parent->hasClassToken('input-field'))
        ) {
            $this->handleErrorMessage($parent);
            return;
        }
        $parent->class('is-error');
        $parent->errorMessage($error);
    }

    private function getContentContext(): array
    {
        return [$this->begin(), $this->end()];
    }

    private function frmName(): string
    {
        if ($this->tag !== 'form' || !$this->includeToken) {
            return '';
        }
        return (new HiddenType())
            ->name('frm_name')
            ->value($this->name ?? '')
            ->generate();
    }

    private function csrftoken(): string
    {
        if ($this->tag !== 'form') {
            return '';
        }
        $length = (int) GlobalKeys::CSRF_TOKEN_LENGTH->value;
        return (new HiddenType())
            ->name('csrfToken')
            ->value($this->token->getCsrfHash($length, $this->name ?? ''))
            ->generate();
    }
}