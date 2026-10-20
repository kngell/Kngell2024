<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ValidationRulesExporterTest extends TestCase
{
    private string $tempDir;
    private ValidationRulesExporter $exporter;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/exporter_' . uniqid();
        mkdir($this->tempDir);

        file_put_contents($this->tempDir . '/sampleRules.yaml', <<<'YAML'
        movements:
          display: Movements
          array:
            ruleValue: true
            custom_message: "Add at least one movement."
          items:
            rules:
              product_id:
                display: Product
                required_if: "quantity|item_condition"

        reference_number:
          display: Reference Number
          when: "something"
          required: true
          unique: true
        YAML);

        $loader = new RulesFileLoader(
            file: new FileSearchManager(),
            searchDirectory: $this->tempDir,
        );

        $messageService = new ValidationMessageService([
            'messages' => [
                'required' => '%s is required.',
                'required_if' => '%s is required when %s is present.',
                'array' => '%s must be an array.',
            ],
            'classes' => [
                'hint' => ['hint'],
                'error' => ['error'],
            ],
        ], $this->createStub(SessionInterface::class));

        $cacheDir = $this->tempDir . '/cache';
        mkdir($cacheDir);
        $cacheManager = new CacheManager(new SmartSerializer(), $cacheDir);

        $processor = new FormValidationRuleProcessor($cacheManager, $loader, $messageService);

        $this->exporter = new ValidationRulesExporter($processor, $messageService);
    }

    protected function tearDown(): void
    {
        FileManager::create()->delete($this->tempDir);
    }

    public function testAllClientRuleValuesAreWrapped(): void
    {
        $payload = $this->exporter->exportForClient('sampleRules');
        $this->assertRuleValuesAreWrapped($payload['rules']);
    }

    public function testServerOnlyRulesAreDropped(): void
    {
        $payload = $this->exporter->exportForClient('sampleRules');

        // `unique` is server-only. It must not appear in the client output.
        $this->assertArrayNotHasKey('unique', $payload['rules']['reference_number']);
        // `required` is client-allowed. It must appear.
        $this->assertArrayHasKey('required', $payload['rules']['reference_number']);
    }

    public function testSettingsCarriesDefaultMessageAndClassesButNotMessages(): void
    {
        $payload = $this->exporter->exportForClient('sampleRules');

        $settings = $payload['settings'];
        $this->assertArrayNotHasKey('messages', $settings);
        $this->assertArrayHasKey('defaultMessage', $settings);
        $this->assertArrayHasKey('classes', $settings);
        $this->assertArrayHasKey('hint', $settings['classes']);
        $this->assertArrayHasKey('error', $settings['classes']);
    }

    public function testSourceFileIsReported(): void
    {
        $payload = $this->exporter->exportForClient('sampleRules');
        $this->assertSame('sampleRules.yaml', $payload['source_file']);
    }

    public function testGetGlobalSettings(): void
    {
        $settings = $this->exporter->getGlobalSettings();

        $this->assertArrayHasKey('defaultMessage', $settings);
        $this->assertArrayHasKey('classes', $settings);
    }

    private function assertRuleValuesAreWrapped(array $rules): void
    {
        foreach ($rules as $field => $fieldRules) {
            if (!is_array($fieldRules)) {
                continue;
            }
            foreach ($fieldRules as $rule => $value) {
                if (in_array($rule, ['display', 'type', 'when'], true)) {
                    continue;
                }
                if ($rule === 'items' && is_array($value)) {
                    if (isset($value['rules']) && is_array($value['rules'])) {
                        $this->assertRuleValuesAreWrapped($value['rules']);
                    }
                    continue;
                }
                $this->assertIsArray($value, "Rule {$rule} on field {$field} is not wrapped");
                $this->assertArrayHasKey('ruleValue', $value, "Rule {$rule} on field {$field} has no ruleValue");
                $this->assertArrayHasKey('message', $value, "Rule {$rule} on field {$field} has no message");
            }
        }
    }
}