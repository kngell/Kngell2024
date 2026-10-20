<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class FlashConfigDTOTest extends TestCase
{
    public function testDefaultIconMapCoversEveryMessageType(): void
    {
        $config = FlashConfigDTO::default();

        foreach (MessageType::cases() as $type) {
            $icon = $config->iconFor($type->value);
            self::assertNotSame(
                FlashConfigDTO::FALLBACK_ICON,
                $icon,
                sprintf(
                    'MessageType::%s (%s) has no icon mapping — it fell back to FALLBACK_ICON.',
                    $type->name,
                    $type->value,
                ),
            );
        }
    }
}
