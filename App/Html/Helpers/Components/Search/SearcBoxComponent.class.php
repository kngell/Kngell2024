<?php

declare(strict_types=1);

final class SearchBoxComponent implements StandAloneComponentInterface
{
    private ?SearchBoxConfig $config = null;

    public function __construct(
        private readonly HtmlBuilder $htmlBuilder,
        private readonly ButtonBuilder $buttonBuilder,
    ) {
    }

    public function withConfig(SearchBoxConfig $config): self
    {
        $this->config = $config;
        return $this;
    }

    public function build(mixed $params = null): ?AbstractHtmlComponent
    {
        if ($this->config === null) {
            return null;
        }

        $html = $this->htmlBuilder;
        $cfg = $this->config;

        $form = $html->form($this->needsCsrf())
            ->action($cfg->formAction)
            ->method($cfg->formMethod)
            ->class(...$cfg->formClass);

        if ($cfg->formName !== null) {
            $form->name($cfg->formName);
        }

        if ($cfg->formId !== null) {
            $form->id($cfg->formId);
        }

        if ($cfg->formAttributes !== []) {
            $form->custom($cfg->formAttributes);
        }

        $input = $html->input('text')
            ->name($cfg->inputName)
            ->placeholder($cfg->placeholder)
            ->class(...$cfg->inputClass);

        if ($cfg->inputAttributes !== []) {
            $input->custom($cfg->inputAttributes);
        }

        $form->add(
            $this->buildSubmitButton(),
            $input,
        );

        return $form;
    }

    private function buildSubmitButton(): AbstractHtmlComponent
    {
        if ($this->config->buttonConfig !== null) {
            return $this->buttonBuilder
                ->fresh()
                ->addConfig($this->config->buttonConfig)
                ->build();
        }

        // Default: icon-only magnifier submit
        return $this->buttonBuilder
            ->fresh()
            ->iconOnly(new IconConfig(icon:'icon-search', iconClass:['Search'], ariaLabel: 'Search'))
            ->add(
                type: 'submit',
                buttonClass: ['search-form__btn'],
            )
            ->build();
    }

    private function needsCsrf(): bool
    {
        return strtolower($this->config->formMethod) === 'post';
    }
}