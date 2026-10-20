<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ValidationMessageServiceTest extends TestCase
{
    private ValidationMessageService $service;

    protected function setUp(): void
    {
        // Minimal config with the standard shape:
        //   validation.messages.<rule>  → default text
        //   validation.classes.hint/error → css class lists
        $config = [
            'messages' => [
                'array' => '%s must be an array.',
                'required' => '%s is required.',
                'min_items' => '%s must have at least %s items.',
            ],
            'classes' => [
                'hint' => ['input-box__hint-text', 'invalid-feedback'],
                'error' => ['has-error'],
            ],
        ];

        // SessionInterface is required by the constructor but unused by
        // resolveRuleMessage. A trivial stub keeps the test focused.
        $session = new class () implements SessionInterface {
            #[Override]
            public function setArray(string $key, mixed $value): void
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function getSessionId(): string
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function delete(string $key): bool
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function invalidate(): void
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function flush(string $key, $value = null): mixed
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function uagent_no_version(): string
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function regenerate(): void
            {
                throw new Exception('Not implemented');
            }

            #[Override]
            public function save(): void
            {
                throw new Exception('Not implemented');
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $default;
            }

            public function set(string $key, mixed $value): void
            {
            }

            public function exists(string $key): bool
            {
                return false;
            }

            public function remove(string $key): void
            {
            }

            public function clear(): void
            {
            }
        };

        $this->service = new ValidationMessageService($config, $session);
    }

    // ── Scalar passthrough ─────────────────────────────────────────

    public function testScalarRuleValuesAreWrapped(): void
    {
        $this->assertSame(
            ['ruleValue' => true, 'message' => '%s must be an array.'],
            $this->service->resolveRuleMessage('array', true),
        );

        $this->assertSame(
            ['ruleValue' => 1, 'message' => '%s must have at least %s items.'],
            $this->service->resolveRuleMessage('min_items', 1),
        );

        $this->assertSame(
            ['ruleValue' => 'new', 'message' => '%s is invalid.'],
            $this->service->resolveRuleMessage('in', 'new'),
        );

        $this->assertSame(
            ['ruleValue' => ['a', 'b'], 'message' => '%s is invalid.'],
            $this->service->resolveRuleMessage('in', ['a', 'b']),
        );
    }

    public function testNullAndFalsyValuesAreWrapped(): void
    {
        $this->assertSame(
            ['ruleValue' => null, 'message' => '%s must be an array.'],
            $this->service->resolveRuleMessage('array', null),
        );

        $this->assertSame(
            ['ruleValue' => false, 'message' => '%s must be an array.'],
            $this->service->resolveRuleMessage('array', false),
        );

        $this->assertSame(
            ['ruleValue' => '', 'message' => '%s must be an array.'],
            $this->service->resolveRuleMessage('array', ''),
        );
    }

    // ── Object form — ruleValue only (no override) ──────────────────

    public function testObjectFormWithoutOverrideInjectsDefaultMessage(): void
    {
        $result = $this->service->resolveRuleMessage('array', [
            RuleMetaKey::RULE_VALUE->value => true,
        ]);

        $this->assertSame(
            [
                RuleMetaKey::RULE_VALUE->value => true,
                'message' => '%s must be an array.',
            ],
            $result,
        );
    }

    // ── Object form — with custom_message override ──────────────────

    public function testObjectFormWithOverrideUsesCustomMessage(): void
    {
        $result = $this->service->resolveRuleMessage('array', [
            RuleMetaKey::RULE_VALUE->value => true,
            RuleMetaKey::CUSTOM_MESSAGE->value => 'Add at least one movement before saving.',
        ]);

        $this->assertSame(
            [
                RuleMetaKey::RULE_VALUE->value => true,
                'message' => 'Add at least one movement before saving.',
            ],
            $result,
        );
    }

    public function testEmptyOverrideFallsBackToDefault(): void
    {
        $result = $this->service->resolveRuleMessage('array', [
            RuleMetaKey::RULE_VALUE->value => true,
            RuleMetaKey::CUSTOM_MESSAGE->value => '',
        ]);

        $this->assertSame('%s must be an array.', $result['message']);
    }

    // ── Object form — extra metadata passthrough ────────────────────

    public function testExtraMetadataKeysAreCarriedThrough(): void
    {
        $result = $this->service->resolveRuleMessage('array', [
            RuleMetaKey::RULE_VALUE->value => true,
            RuleMetaKey::CUSTOM_MESSAGE->value => 'X',
            RuleMetaKey::SEVERITY->value => 'warning',
            RuleMetaKey::GROUPS->value => ['create', 'update'],
        ]);

        $this->assertSame('warning', $result[RuleMetaKey::SEVERITY->value]);
        $this->assertSame(['create', 'update'], $result[RuleMetaKey::GROUPS->value]);
    }

    public function testCustomMessageIsNotDuplicatedInResolvedShape(): void
    {
        // After resolution, only `message` exists — `custom_message` is
        // collapsed into it. This keeps the client reading a single key.
        $result = $this->service->resolveRuleMessage('array', [
            RuleMetaKey::RULE_VALUE->value => true,
            RuleMetaKey::CUSTOM_MESSAGE->value => 'X',
        ]);

        $this->assertArrayHasKey('message', $result);
        $this->assertArrayNotHasKey(RuleMetaKey::CUSTOM_MESSAGE->value, $result);
    }

    // ── Object form — malformed (no ruleValue key) ──────────────────

    public function testObjectWithoutRuleValueKeyIsWrappedLikeScalar(): void
    {
        // Missing `ruleValue` → the object is opaque so it is wrapped as a
        // scalar value: no value is invented, only the default message added.
        $input = ['not' => 'a rule'];
        $this->assertSame(
            ['ruleValue' => $input, 'message' => '%s must be an array.'],
            $this->service->resolveRuleMessage('array', $input),
        );
    }

    // ── Existing methods unchanged ──────────────────────────────────

    public function testGetMessageStillReadsGlobalDefaults(): void
    {
        $this->assertSame('%s must be an array.', $this->service->getMessage('array'));
        $this->assertSame('%s is required.', $this->service->getMessage('required'));
    }

    public function testGetAllMessagesReturnsConfigMessages(): void
    {
        $all = $this->service->getAllMessages();
        $this->assertArrayHasKey('array', $all);
        $this->assertArrayHasKey('required', $all);
    }
}