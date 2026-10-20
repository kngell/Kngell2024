<?php

declare(strict_types=1);

trait ElementFactoryTrait
{
    public function input(string $type): AbstractInput
    {
        $inputType = ucfirst(strtolower($type)) . 'Type';
        try {
            $input = new $inputType();
            if ($type === 'tel') {
                $input->withInternationalFormat()
                ->withPhoneValidation();
            }
            return $input;
        } catch (Throwable $th) {
            throw new FormElementNotFound($inputType);
        }
    }

    public function htmlBlock(?string $htmlBlock = null): HtmlBlockElement
    {
        return new HtmlBlockElement($htmlBlock ?? '');
    }

    public function text(?string $text = null): HtmlTextElement
    {
        return new HtmlTextElement($text ?? '');
    }

    public function label(?string $message = null): LabelElement
    {
        return new LabelElement($message);
    }

    public function select(): SelectElement
    {
        return new SelectElement();
    }

    public function link(): HtmlLinkElement
    {
        return new HtmlLinkElement();
    }

    public function option(string $key = '', mixed $value = null): SelectOption
    {
        return new SelectOption($key, $value);
    }

    public function customOption(string $key = '', mixed $value = null): SelectOption
    {
        return new SelectOption($key, $value, 'li');
    }

    public function button(string $type = ''): ButtonElement
    {
        return new ButtonElement($type);
    }
}