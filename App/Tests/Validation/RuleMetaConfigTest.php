<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class RuleMetaConfigTest extends TestCase
{
    public function testBuildsFromCompleteWrapper(): void
    {
        $meta = RuleMetaConfig::fromArray([
            'ruleValue' => true,
            'message' => 'X',
        ]);

        $this->assertTrue($meta->ruleValue);
        $this->assertSame('X', $meta->message);
    }

    public function testCarriesScalarRuleValuesOfAnyType(): void
    {
        $this->assertSame(1, RuleMetaConfig::fromArray(['ruleValue' => 1, 'message' => 'M'])->ruleValue);
        $this->assertSame('q|i', RuleMetaConfig::fromArray(['ruleValue' => 'q|i', 'message' => 'M'])->ruleValue);
        $this->assertSame(
            ['a', 'b'],
            RuleMetaConfig::fromArray(['ruleValue' => ['a', 'b'], 'message' => 'M'])->ruleValue,
        );
    }

    public function testUsesFallbackMessageWhenWrapperOmitsIt(): void
    {
        $meta = RuleMetaConfig::fromArray(['ruleValue' => true], 'default text');
        $this->assertSame('default text', $meta->message);
    }

    public function testUsesEmptyStringWhenNeitherMessageNorFallbackProvided(): void
    {
        $meta = RuleMetaConfig::fromArray(['ruleValue' => true]);
        $this->assertSame('', $meta->message);
    }

    public function testExposesOptionalMetadata(): void
    {
        $meta = RuleMetaConfig::fromArray([
            'ruleValue' => true,
            'message' => 'M',
            'severity' => 'warning',
            'groups' => ['create'],
        ]);

        $this->assertSame('warning', $meta->severity);
        $this->assertSame(['create'], $meta->groups);
    }

    public function testDefaultsWhenMetadataAbsent(): void
    {
        $meta = RuleMetaConfig::fromArray(['ruleValue' => true, 'message' => 'M']);
        $this->assertNull($meta->severity);
        $this->assertSame([], $meta->groups);
    }
}