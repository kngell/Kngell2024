<?php

declare(strict_types=1);

trait HtmlAttributesTrait
{
    protected string $accesskey;
    protected array $class = [];
    protected string $contenteditable;
    protected string $data;
    protected string $dir;
    protected string $draggable;
    protected string $enterkeyhint;
    protected ?Presence $hidden;
    protected string $id;
    protected string $inert;
    protected string $inputmode;
    protected string $lang;
    protected string $popover;
    protected string $spellcheck;
    protected array $style;
    protected int $tabindex;
    protected string $title;
    protected string $translate;
    protected string $align;
    protected string $href;
    protected string|null $src;
    protected string $alt;
    protected string $script;
    protected string $text;
    protected ?Presence $controls;
    protected string $dataBsToggle;
    protected array $custom;
    protected string $loading; //"lazy", "eager","auto"
    protected ?Presence $defer;

    public function accesskey(string $accesskey): static
    {
        $this->accesskey = $accesskey;
        return $this;
    }

    public function contenteditable(string $contenteditable): static
    {
        $this->contenteditable = $contenteditable;
        return $this;
    }

    public function data(string $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function dir(string $dir): static
    {
        $this->dir = $dir;
        return $this;
    }

    public function draggable(string $draggable): static
    {
        $this->draggable = $draggable;
        return $this;
    }

    public function enterkeyhint(string $enterkeyhint): static
    {
        $this->enterkeyhint = $enterkeyhint;
        return $this;
    }

    public function hidden(bool $hidden = true): static
    {
        $this->hidden = $hidden ? Presence::of('hidden') : null;
        return $this;
    }

    public function id(string $id): static
    {
        $this->id = $id;
        return $this;
    }

    public function inert(string $inert): static
    {
        $this->inert = $inert;
        return $this;
    }

    public function inputmode(string $inputmode): static
    {
        $this->inputmode = $inputmode;
        return $this;
    }

    public function lang(string $lang): static
    {
        $this->lang = $lang;
        return $this;
    }

    public function popover(string $popover): static
    {
        $this->popover = $popover;
        return $this;
    }

    public function spellcheck(string $spellcheck): static
    {
        $this->spellcheck = $spellcheck;
        return $this;
    }

    public function tabindex(int $tabindex): static
    {
        $this->tabindex = $tabindex;
        return $this;
    }

    public function title(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function translate(string $translate): static
    {
        $this->translate = $translate;
        return $this;
    }

    public function align(string $align): static
    {
        $this->align = $align;
        return $this;
    }

    public function href(string $href): static
    {
        $this->href = $href;
        return $this;
    }

    public function src(string $src): static
    {
        $this->src = $src;
        return $this;
    }

    public function alt(string $alt): static
    {
        $this->alt = $alt;
        return $this;
    }

    public function script(string $script): static
    {
        $this->script = $script;
        return $this;
    }

    public function controls(bool $controls = true): static
    {
        $this->controls = $controls ? Presence::of('controls') : null;
        return $this;
    }

    public function dataBsToggle(string $dataBsToggle): static
    {
        $this->dataBsToggle = $dataBsToggle;
        return $this;
    }

    public function class(string ...$class): static
    {
        $this->class = array_merge($this->class, $class);
        return $this;
    }

    public function removeClass(string $class): static
    {
        $key = array_search($class, $this->class, true);
        if ($key !== false) {
            unset($this->class[$key]);
            $this->class = array_values($this->class);
        }
        return $this;
    }

    public function getClass(): array
    {
        return $this->class;
    }

    public function style(array $style): static
    {
        if (!isset($this->style)) {
            $this->style = [];
        }
        $this->style = array_merge($this->style, $style);
        return $this;
    }

    public function custom(array $custom): static
    {
        if (!isset($this->custom)) {
            $this->custom = [];
        }
        $this->custom = array_merge($this->custom, $custom);
        return $this;
    }

    public function customAttr(string|int|bool ...$customAttr): static
    {
        return $this->attribute(...$customAttr);
    }

    public function attr(string|int|bool ...$customAttr): static
    {
        return $this->attribute(...$customAttr);
    }

    public function defer(bool $defer = true): static
    {
        $this->defer = $defer ? Presence::of('defer') : null;
        return $this;
    }

    public function attribute(string|int|bool ...$customAttr): static
    {
        $attrs = [];

        if (ArrayUtils::isAssoc($customAttr)) {
            $attrs = $customAttr;
        }
        // 👇 Use elseif so only ONE executes
        elseif (ArrayUtils::isSequentialKeyValueList($customAttr)) {
            $attrs = ArrayUtils::fromSequentialToAssoc($customAttr);
        }

        if (!isset($this->custom)) {
            $this->custom = [];
        }
        $this->custom = array_merge($this->custom, $attrs);
        return $this;
    }

    /**
     * @param string $loading
     *
     * @return static
     */
    public function loading(string $loading): static
    {
        $this->loading = $loading;

        return $this;
    }

    public function hasInputBoxContainer(): bool
    {
        foreach ($this->class as $className) {
            if (str_starts_with(trim($className), 'input-box')) {
                return true;
            }
        }
        return false;
    }

    public function hasInputFieldContainer(): bool
    {
        return $this->hasClassToken('input-field');
    }

    public function hasClassToken(string $token): bool
    {
        foreach ($this->class as $className) {
            foreach (explode(' ', (string) $className) as $part) {
                if (trim($part) === $token) {
                    return true;
                }
            }
        }
        return false;
    }

    public function hasClassPrefix(string $prefix): bool
    {
        foreach ($this->class as $className) {
            foreach (explode(' ', (string) $className) as $part) {
                if (str_starts_with(trim($part), $prefix)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function isRequired(): bool
    {
        return in_array('is-required', $this->class);
    }
}