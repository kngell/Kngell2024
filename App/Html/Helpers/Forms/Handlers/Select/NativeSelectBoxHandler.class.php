<?php

declare(strict_types=1);

class NativeSelectBoxHandler extends AbstractSelectHandler
{
    #[Override]
    public function supports(string $fieldType): bool
    {
        return $fieldType === 'select';
    }

    #[Override]
    protected function getSelectClasses(array $field): string
    {
        return InputBox::INPUT_SELECT;
    }

    #[Override]
    protected function createBaseSelect(array $field, FormBuilder $form, string $fieldId): ?AbstractHtmlComponent
    {
        $populateValue = $field['populate'] ?? true;

        $select = $form->select()
            ->id($fieldId)
            ->class($this->getSelectClasses($field))
            ->name($field['name'])
            ->placeholder($this->getPlaceholderText($field));

        if (!$populateValue) {
            $select->shouldPopulate(false);
        }

        if (isset($field['attributes'])) {
            $select->custom($field['attributes']);
        }
        if (!empty($field['required'])) {
            $select->required();
        }
        if (!empty($field['disabled'])) {
            $select->disabled(true);
        }

        return $select;
    }

    #[Override]
    protected function getOptionData(array $field, AbstractForm $formInstance): array
    {
        $options = parent::getOptionData($field, $formInstance);

        // Inject placeholder as an empty option (same behavior as NativeSelectFieldHandler)
        if (!empty($field['placeholder']) && !array_key_exists('', $options)) {
            $options = ['' => $field['placeholder']] + $options;
        }

        return $options;
    }

    #[Override]
    protected function shouldSkipOption(string|int $optionValue, array $field): bool
    {
        // The placeholder '' option is injected above; never skip it.
        return false;
    }

    #[Override]
    protected function configureOption(
        AbstractHtmlComponent $option,
        string|int $optionValue,
        mixed $label,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): void {
        if (!empty($field['optionClass']) && is_array($field['optionClass'])) {
            $option->class(...$field['optionClass']);
        }
    }

    #[Override]
    protected function decorateSelect(
        AbstractHtmlComponent $select,
        array $field,
        FormBuilder $form,
        AbstractForm $formInstance,
    ): AbstractHtmlComponent {
        if (empty($field['suffixIcon'])) {
            return $select;
        }

        $container = $form->tag('div')->class(InputBox::INPUT_CONTAINER);
        $container->add($select);
        $container->add(
            $formInstance->createIconWrapper(
                $field['suffixIcon'],
                InputBox::SUFFIX_CLASS,
                'Suffix',
                $form,
            ),
        );

        return $container;
    }
}