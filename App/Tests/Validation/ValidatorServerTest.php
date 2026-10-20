<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ValidatorServerTest extends TestCase
{
    private string $tempDir;
    private FormValidationRuleProcessor $processor;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/validator_' . uniqid();
        mkdir($this->tempDir);

        file_put_contents($this->tempDir . '/testRules.yaml', <<<'YAML'
        reference_number:
          display: Reference Number
          required: true
        YAML);

        $loader = new RulesFileLoader(new FileSearchManager(), $this->tempDir);

        $messageService = new ValidationMessageService(
            [
                'messages' => ['required' => '%s is required.'],
                'classes' => ['hint' => ['hint'], 'error' => ['error']],
            ],
            $this->createStub(SessionInterface::class),
        );

        $cacheDir = $this->tempDir . '/cache';
        mkdir($cacheDir);
        $cacheManager = new CacheManager(new SmartSerializer(), $cacheDir);

        $this->processor = new FormValidationRuleProcessor($cacheManager, $loader, $messageService);
    }

    protected function tearDown(): void
    {
        FileManager::create()->delete($this->tempDir);
    }

    public function testUsesResolvedMessageFromWrapper(): void
    {
        $validator = new Validator(ValidationConfig::default(), $this->processor);
        $result = $validator->validate(['reference_number' => ''], 'testRules');

        $errors = $result->getErrors();
        $this->assertNotEmpty($errors['reference_number'] ?? null);
        $this->assertStringContainsString('required', strtolower((string) $errors['reference_number'][0]));
    }

    public function testRaisesRulesFileNotFound(): void
    {
        $this->expectException(ValidationException::class);
        $validator = new Validator(ValidationConfig::default(), $this->processor);
        $validator->validate([], 'nonexistent');
    }

    public function testUsesCustomMessageFromWrapper(): void
    {
        file_put_contents($this->tempDir . '/overrideRules.yaml', <<<'YAML'
    movements:
      display: Movements
      array:
        ruleValue: true
        custom_message: "Add at least one movement."
    YAML);

        $validator = new Validator(ValidationConfig::default(), $this->processor);
        $result = $validator->validate(['movements' => ['add' => []]], 'overrideRules');

        $errors = $result->getErrors();
        $this->assertStringContainsString(
            'Add at least one movement',
            (string) ($errors['movements'][0] ?? ''),
        );
    }
}