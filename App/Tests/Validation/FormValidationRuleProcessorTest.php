<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class FormValidationRuleProcessorTest extends TestCase
{
    private string $tempDir;
    private FormValidationRuleProcessor $processor;
    private CacheManager $cacheManager;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/rules_' . uniqid();
        mkdir($this->tempDir);

        $loader = new RulesFileLoader(
            file: new FileSearchManager(),
            searchDirectory: $this->tempDir,
        );

        $messageService = new ValidationMessageService([
            'messages' => [
                'required' => '%s is required.',
                'required_if' => '%s is required when %s is present.',
                'array' => '%s must be an array.',
                'numeric' => '%s must be a number.',
                'min_value' => '%s must be at least %s.',
            ],
            'classes' => [
                'hint' => ['hint'],
                'error' => ['error'],
            ],
        ], /* session */ $this->createStub(SessionInterface::class));

        $cacheDir = $this->tempDir . '/cache';
        mkdir($cacheDir);
        $this->cacheManager = new CacheManager(
            serializer: new SmartSerializer()/* your SmartSerializer implementation */,
            baseCachePath: $cacheDir,
        );
        $this->processor = new FormValidationRuleProcessor(
            cacheManager: $this->cacheManager,
            rulesLoader: $loader,
            messageService: $messageService,
        );
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testCachedPayloadCarriesSourceFileMetadata(): void
    {
        $this->writeRules('sample', "a:\n  required: true\n");
        $this->processor->process('sample');

        $cache = $this->cacheManager->createCache('formRules');
        $key = $cache->getKeys('export_validation_rules_sample_*')[0] ?? null;
        $this->assertNotNull($key);
        $cached = $cache->get($key);

        $this->assertArrayHasKey('_metadata', $cached);
        $this->assertArrayHasKey('source_file', $cached['_metadata']);
    }

    public function testScalarRuleValuesAreWrapped(): void
    {
        $this->writeRules('sample', <<<'YAML'
        movements:
          array: true
          items:
            rules:
              product_id:
                display: Product
                required_if: "quantity|item_condition"
        YAML);

        $rules = $this->processor->process('sample');

        $this->assertSame(
            ['ruleValue' => true, 'message' => '%s must be an array.'],
            $rules['movements']['array'],
        );

        $this->assertSame(
            ['ruleValue' => 'quantity|item_condition', 'message' => '%s is required when %s is present.'],
            $rules['movements']['items']['rules']['product_id']['required_if'],
        );
    }

    public function testObjectRuleValuesWithOverrideCollapseToMessage(): void
    {
        $this->writeRules('sample', <<<'YAML'
        movements:
          array:
            ruleValue: true
            custom_message: "Add at least one movement."
        YAML);

        $rules = $this->processor->process('sample');

        $this->assertSame(
            ['ruleValue' => true, 'message' => 'Add at least one movement.'],
            $rules['movements']['array'],
        );

        $this->assertArrayNotHasKey('custom_message', $rules['movements']['array']);
    }

    public function testStructuralKeysArePassedThroughUntouched(): void
    {
        $this->writeRules('sample', <<<'YAML'
stock_reference_number:
  display: Reference Number
  when: "something"
  required: true
YAML);

        $rules = $this->processor->process('sample');

        $this->assertSame('Reference Number', $rules['stock_reference_number']['display']);
        $this->assertSame('something', $rules['stock_reference_number']['when']);
        $this->assertSame(
            ['ruleValue' => true, 'message' => '%s is required.'],
            $rules['stock_reference_number']['required'],
        );
    }

    public function testRepeatedCallsHitTheCache(): void
    {
        $this->writeRules('sample', "a:\n  required: true\n");

        $first = $this->processor->process('sample');
        $second = $this->processor->process('sample');

        // Cached payload includes `_metadata` — the tree itself is stable.
        $this->assertSame($first, $second);
    }

    public function testInvalidatedWhenFileMtimeChanges(): void
    {
        $this->writeRules('sample', "a:\n  required: true\n");
        $first = $this->processor->process('sample');

        // Touch with a new mtime and change the content.
        sleep(1);   // ensure mtime advances
        $this->writeRules('sample', "a:\n  required: true\nb:\n  required: true\n");
        clearstatcache();

        $second = $this->processor->process('sample');

        $this->assertNotSame($first, $second);
        $this->assertArrayHasKey('b', $second);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }

    private function writeRules(string $name, string $yaml): void
    {
        file_put_contents($this->tempDir . '/' . $name . '.yaml', $yaml);
    }
}