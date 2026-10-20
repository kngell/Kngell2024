<?php

declare(strict_types=1);
final class ConfirmDeletionFormConfigFactory extends AbstractFormConfigFactory
{
    private ?BlockType $blockType = null;

    public function setBlockType(?BlockType $blockType = null): self
    {
        $this->blockType = $blockType;
        return $this;
    }

    public function headerTitle(): ?string
    {
        return 'Confirm Deletion';
    }

    #[Override]
    protected function formKey(): string
    {
        return ModalIdentifier::CONFIRM_DELETION->value;
    }

    #[Override]
    protected function entityDescriptor(): ?EntityDescriptor
    {
        return new EntityDescriptor(
            key: ModalIdentifier::CONFIRM_DELETION->value,
            displayName: ModalIdentifier::CONFIRM_DELETION->getLabel(),
            plural: ModalIdentifier::CONFIRM_DELETION->getPlural(),
            basePath:    '/admin/confirm-deletion',
        );
    }

    #[Override]
    protected function buildSections(): array
    {
        return [
            DeletionCheckBoxSection::class,
            DeletionImpactSection::class,
            DeletionOptionSection::class,
            DeletionSummarySection::class,
        ];
    }

    #[Override]
    protected function getFieldHandlers(): array
    {
        return [new InputFieldHandler()];
    }

    #[Override]
    protected function getLayoutBuilder(): ?FormLayoutInterface
    {
        return new SimpleFormLayout();
    }

    #[Override]
    protected function getEnumClass(): ?string
    {
        return ConfirmDeletionSection::class;
    }

    #[Override]
    protected function isFooterEnabled(): bool
    {
        return false;
    }

    #[Override]
    protected function getStandAloneFooter(): bool
    {
        return true;
    }

    #[Override]
    protected function customAttributes(): array
    {
        return [
            'data-validate' => 'true',
            'data-validation-rules' => 'confirmDeletionRules',
            'data-ajax-form' => 'confirm-deletion',
        ];
    }

    #[Override]
    protected function getHiddenFields(): array
    {
        $hiddenFields = [
            FormFieldConfig::create(name: 'id', type: 'hidden')
                ->setMap('id[value'),
        ];

        if ($this->blockType !== null) {
            $hiddenFields[] = FormFieldConfig::create(
                name: 'block_type',
                type: 'hidden',
            );
        }

        return $hiddenFields;
    }

    #[Override]
    protected function getFieldLayouts(): array
    {
        return [
            'input' => new FieldLayout(),
            'checkbox' => new FieldCheckboxLayout(),
        ];
    }

    #[Override]
    protected function getFormContainerClass(): array
    {
        return ['modal-body', 'confirm-deletion__body'];
    }

    #[Override]
    protected function formClass(): array
    {
        return ['confirm-deletion-frm'];
    }

    #[Override]
    protected function formId(): string
    {
        return 'confirm-deletion-frm';
    }

    #[Override]
    protected function formName(): string
    {
        return 'confirm-deletion-frm';
    }
}