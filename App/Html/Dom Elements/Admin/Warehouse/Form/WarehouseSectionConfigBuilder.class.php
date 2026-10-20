<?php

declare(strict_types=1);

class WarehouseSectionConfigBuilder implements FormSectionConfigBuilderInterface
{
    public function __construct(private readonly UserOptionsService $userOptionsService, private readonly CountryOptionsService $countryOptionsService)
    {
    }

    #[Override]
    public function buildMediaConfig(): array
    {
        return [
        ];
    }

    #[Override]
    public function buildRegularConfig(): array
    {
        return [
            RegularSectionConfig::create(
                key: WarehouseSections::BASIC_INFO->value,
                title: 'Basic Information',
            )->addField(
                FormFieldConfig::create(
                    name: 'name',
                    type: 'text',
                )->setLabel('Warehouse Name')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setFooter(['error' => '']),
            )->addField(
                FormFieldConfig::create(
                    name: 'code',
                    type: 'text',
                )->setLabel('Warehouse Code')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setFooter(['error' => '']),
            )->addField(
                FormFieldConfig::create(
                    name: 'phone',
                    type: 'text',
                )->setLabel('Phone')
              ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'email',
                    type: 'text',
                )->setLabel('Email')
              ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'managed_by',
                    type: 'select',
                )->setLabel('Managed By')
              ->setRequired()
              ->withRightIcon()
              ->setOptions($this->userOptionsService->getActiveOptions())
              ->setFooter(['error' => ''])
              ->setDisabled(false),
            )->setRowIndicesConfig(
                [
                    [
                        'indices' => [0, 1],  // name + code
                        'class' => ['form-row'],
                    ],
                    [
                        'indices' => [2],  // phone
                        'class' => ['form-row'],
                    ],
                    [
                        'indices' => [3],  // email
                        'class' => ['form-row'],
                    ],
                    [
                        'indices' => [4],  // managed by
                        'class' => ['form-row'],
                    ],
                ],
            ),

            RegularSectionConfig::create(
                key: WarehouseSections::ADDRESS->value,
                title: 'Address Information',
            )->addField(
                FormFieldConfig::create(
                    name: 'address_line1',
                    type: 'textarea',
                )->setLabel('Address Line 1')
               ->setRows(2)
               ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'address_line2',
                    type: 'text',
                )->setLabel('Address Line 2')
               ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'postal_code',
                    type: 'text',
                )->setLabel('Postal Code')
               ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'city',
                    type: 'text',
                )->setLabel('City')
               ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'state',
                    type: 'text',
                )->setLabel('State')
               ->setPlaceholder(' '),
            )->addField(
                FormFieldConfig::create(
                    name: 'country',
                    type: 'select',
                )->setLabel('Country')
               ->setPlaceholder(' ')
               ->withRightIcon()
               ->setOptions($this->countryOptionsService->getActiveOptions()),
            )->setRowIndicesConfig(
                [
                    [
                        'indices' => [0],  // Address Line 1
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [1],  // address line 2
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [2, 3],  // postal code + city
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [4],  //state
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [5], // country
                        'class' => ['form-row'],
                    ],
                ],
            ),

            RegularSectionConfig::create(
                key: WarehouseSections::SETTINGS->value,
                title: 'Settings & Status',
            )->addField(
                FormFieldConfig::create(
                    name: 'notes',
                    type: 'textarea',
                )->setLabel('Extra Notes')
                ->setPlaceholder(' ')
                ->setRows(5),
            )->addField(
                FormFieldConfig::create(
                    name: 'is_active',
                    type: 'toggle-switch',
                )->setLabel('Active Status')
                ->setPosition('left')
                ->setDefaultValue(true),
            )->addField(
                FormFieldConfig::create(
                    name: 'is_primary',
                    type: 'toggle-switch',
                )->setLabel('Primary Warehouse')
                ->setPosition('left')
                ->setDefaultValue(false),
            )->setRowIndicesConfig(
                [
                    [
                        'indices' => [0],  // notes
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [1],  // status
                        'class' => ['form-row', 'horizontal'],
                    ],
                    [
                        'indices' => [2],  // primary
                        'class' => ['form-row', 'horizontal'],
                    ],
                ],
            ),
        ];
    }
}