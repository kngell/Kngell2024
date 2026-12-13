<?php

declare(strict_types=1);

class StockInMediaSection extends BaseMediaSection
{
    public function getKey(): string
    {
        return StockInSectionKeys::MEDIA->value;
    }

    public function getFieldMapping(array $formValues = []): array
    {
        return [
            'stock_receipt.*.attachment_path' => 'attachment_path[]',
        ];
    }

    protected function getMediaConfig(): MediaSectionConfig
    {
        return MediaSectionConfig::create(
            key: 'sotckIn-media',
            title: 'Attach Inspection Report',
            dropzoneConfig: DropzoneConfig::create('attachement-files')
            ->setFieldName('attachment_path')
            ->setDragText('Drag & drop files (package List, Quality...) or click to upload')
            ->setHintText('Recommended: 1920x1080 • Max 2MB')
            ->setMultiple(true),
        )->setWrapperClass(['attachements'])
            ->setSubtitle('Quality docs')
            ->setShowRequired(false)
            ->setIconTitle('icon-image')
            ->setAltTextName('alt_text');
    }
}