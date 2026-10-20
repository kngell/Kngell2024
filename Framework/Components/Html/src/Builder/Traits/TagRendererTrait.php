<?php

declare(strict_types=1);

trait TagRendererTrait
{
    protected const array VOID_TAGS = [
        'area', 'base', 'br', 'col', 'embed', 'hr',
        'img', 'input', 'link', 'meta', 'param',
        'source', 'track', 'wbr',
    ];

    private const array SEPARATORS = [
        'class' => ' ',
        'style' => '; ',
        'data-tags' => ',',
    ];
    private const array NON_ATTRIBUTE_PROPS = [
        'content', 'tag', 'key', 'parent', 'children',
        'formErrors', 'formValues', 'htmlState',
        'errorMessage', 'defaultValue', 'populateValue',
        'clearContent', 'skipGenerate', 'contentUp',
        'htmlBlock', 'token', 'position', 'level',
        'includeToken', 'wireDateFormat',
    ];

    protected function getTagAttributes(array $tagAttrs, string $tag): string
    {
        error_log(sprintf(
            'TAGATTRS tag=%s attrs=%s',
            $tag,
            json_encode(array_map(
                fn ($v) => is_object($v) ? get_class($v) : $v,
                $tagAttrs,
            )),
        ));
        if (empty($tag)) {
            return '';
        }

        $attributes = ['<' . $tag];
        $skipValue = isset($tagAttrs['populateValue']) && $tagAttrs['populateValue'] === false;

        foreach ($tagAttrs as $attr => $value) {
            if (
                in_array($attr, self::NON_ATTRIBUTE_PROPS, true)
                || (is_object($value) && !$value instanceof Presence)   // ← allow Presence through
            ) {
                continue;
            }

            if ($skipValue && $attr === 'value') {
                continue;
            }

            $attribute = $this->tagAttribute($attr, $value);
            if ($attribute !== '') {
                $attributes[] = $attribute;
            }
        }

        $attributes[] = in_array(strtolower($tag), self::VOID_TAGS, true) ? ' />' : '>';
        return implode('', $attributes);
    }

    private function tagAttribute(string $key, string|array|bool|int|null|Presence $value): string
    {
        return match (true) {
            $key === 'action' => ' ' . $key . '="' . $value . '"',

            $key === 'value'
                && $value === ''
                && $this instanceof SelectOption
                => ' value=""',

            default => TagAttributeHelper::build($key, $value),
        };
    }
}