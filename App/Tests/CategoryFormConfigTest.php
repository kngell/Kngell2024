<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CategoryFormConfigTest extends TestCase
{
    private CategoryFormConfigFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new CategoryFormConfigFactory(
            $this->createStub(FileMetadataService::class),
            $this->createStub(IconBuilder::class),
            new EntityMetaRegistry(),
        );
    }

    public function testSubmitTextIsFromYaml(): void
    {
        $metadataService = $this->createStub(FileMetadataService::class);
        $iconBuilder = $this->createStub(IconBuilder::class);
        $registry = new EntityMetaRegistry();

        $factory = new CategoryFormConfigFactory(
            $metadataService,
            $iconBuilder,
            $registry,
        );

        $config = $factory->createFormConfig();

        self::assertSame('Save Category', $config->getSubmitText());
    }

    public function testCategoryFormConfigMatchesPreRefactorOutput(): void
    {
        $config = $this->factory->createFormConfig();

        self::assertSame('category', $config->getFormKey());
        self::assertSame('Category Manager', $config->getHeaderTitle());
        self::assertSame('Save Category', $config->getSubmitText());
        self::assertSame('icon-save', $config->getSubmitIcon());
        self::assertSame('category-form__id', $config->getFormId());
        self::assertSame('category-frm', $config->getFormName());
        self::assertSame(['category-frm'], $config->getFormClass());
        self::assertSame(['category__body'], $config->getFormContainerClass());
        self::assertSame(['category__footer'], $config->getFooterClass());
        self::assertTrue($config->isShowProgressBar());
        self::assertCount(10, $config->getSections());
        self::assertCount(2, $config->getHiddenFields());
        self::assertCount(6, $config->getFieldHandlers());
        self::assertNotNull($config->getTabConfig());
        self::assertNotNull($config->getSectionGroupManager());
        self::assertNotNull($config->getFieldRenderer());
        self::assertNotNull($config->getSectionRenderer());
    }
}