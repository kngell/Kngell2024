<?php

declare(strict_types=1);

class SelectOption extends AbstractHtmlComponent
{
    private bool $selected = false;
    private string $key;

    public function __construct(string $key, mixed $content, string $tag = 'option')
    {
        $this->key = $key;
        $this->content = $content;
        $this->tag = $tag;
        parent::__construct();
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function isSelected(): bool
    {
        return $this->selected;
    }

    /**
     * Set by SelectElement::populateOptions(). Never called by generate().
     */
    public function selected(bool $selected = true): static
    {
        $this->selected = $selected;
        return $this;
    }

    #[Override]
    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled ? Presence::of('disabled') : null;
        return $this;
    }

    public function key(string $key): static
    {
        $this->key = $key;
        return $this;
    }

    #[Override]
    public function value(mixed $value): static
    {
        $this->content = $value;
        return $this;
    }

    public function generate(): string
    {
        $attrs = array_merge(['value' => $this->key], get_object_vars($this));

        error_log(sprintf(
            'OPTION key=%s attrs=%s',
            $this->key,
            json_encode(array_map(
                fn ($v) => is_object($v) ? get_class($v) : $v,
                $attrs,
            )),
        ));

        return implode('', [
            $this->getTagAttributes($attrs, $this->tag),
            $this->content ?? '',
            '</' . $this->tag . '>',
        ]);
    }

    // public function generate(): string
    // {
    //     $attrs = array_merge(['value' => $this->key], get_object_vars($this));

    //     if (getenv('DEBUG_ATTRS')) {
    //         file_put_contents('/tmp/option-attrs.log', sprintf(
    //             "OPTION key=%s\n%s\n---\n",
    //             $this->key,
    //             var_export(array_map(
    //                 fn ($v) => is_object($v) ? get_class($v) : $v,
    //                 $attrs,
    //             ), true),
    //         ), FILE_APPEND);
    //     }
    //     return implode('', [
    //         $this->getTagAttributes($attrs, $this->tag),
    //         $this->content ?? '',
    //         '</' . $this->tag . '>',
    //     ]);
    // }
}