<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class IdValueNormalizerTest extends TestCase
{
    // ─── normalize() ─────────────────────────────────────────────

    public function test_returns_null_for_null(): void
    {
        $this->assertNull($this->makeNormalizer()->normalize(null));
    }

    public function test_returns_null_for_empty_string(): void
    {
        $this->assertNull($this->makeNormalizer()->normalize(''));
    }

    public function test_returns_int_for_int(): void
    {
        $this->assertSame(42, $this->makeNormalizer()->normalize(42));
    }

    public function test_casts_numeric_string_to_int(): void
    {
        $this->assertSame(42, $this->makeNormalizer()->normalize('42'));
    }

    public function test_returns_string_for_uuid(): void
    {
        $uuid = Uuid::uuid4()->toString();

        $this->assertSame($uuid, $this->makeNormalizer()->normalize($uuid));
    }

    public function test_returns_string_for_uuid_interface(): void
    {
        $uuid = Uuid::uuid4();

        $this->assertSame($uuid->toString(), $this->makeNormalizer()->normalize($uuid));
    }

    public function test_delegates_obfuscated_token_to_obfuscator(): void
    {
        $normalizer = $this->makeNormalizer(['hash:abc' => 99]);

        $this->assertSame(99, $normalizer->normalize('hash:abc'));
    }

    public function test_returns_null_when_obfuscator_fails(): void
    {
        $normalizer = $this->makeNormalizer([]);

        $this->assertNull($normalizer->normalize('hash:unknown'));
    }

    public function test_returns_null_for_unsupported_types(): void
    {
        $normalizer = $this->makeNormalizer();

        $this->assertNull($normalizer->normalize([]));
        $this->assertNull($normalizer->normalize(new stdClass()));
        $this->assertNull($normalizer->normalize(3.14));   // float is not int
    }

    // ─── normalizeToInt() ────────────────────────────────────────

    public function test_normalize_to_int_returns_int(): void
    {
        $this->assertSame(42, $this->makeNormalizer()->normalizeToInt(42));
        $this->assertSame(42, $this->makeNormalizer()->normalizeToInt('42'));
    }

    public function test_normalize_to_int_rejects_uuid(): void
    {
        $uuid = Uuid::uuid4()->toString();

        $this->assertNull($this->makeNormalizer()->normalizeToInt($uuid));
    }

    public function test_normalize_to_int_rejects_zero_and_negative(): void
    {
        $normalizer = $this->makeNormalizer();

        $this->assertNull($normalizer->normalizeToInt(0));
        $this->assertNull($normalizer->normalizeToInt(-1));
        $this->assertNull($normalizer->normalizeToInt('0'));
        $this->assertNull($normalizer->normalizeToInt('-5'));
    }

    public function test_normalize_to_int_resolves_obfuscated_token(): void
    {
        $normalizer = $this->makeNormalizer(['hash:abc' => 7]);

        $this->assertSame(7, $normalizer->normalizeToInt('hash:abc'));
    }

    public function test_normalize_to_int_returns_null_for_null(): void
    {
        $this->assertNull($this->makeNormalizer()->normalizeToInt(null));
    }

    /**
     * @param array<string, int> $obfuscatorMapping
     */
    private function makeNormalizer(array $obfuscatorMapping = []): IdValueNormalizer
    {
        $obfuscator = new class ($obfuscatorMapping) extends ObfuscatorManager {
            public function __construct(private array $mapping)
            {
                // skip parent constructor — this is a test double
            }

            public function deobfuscate(mixed $value): ?int
            {
                if (!is_string($value)) {
                    return null;
                }
                return $this->mapping[$value] ?? null;
            }
        };

        return new IdValueNormalizer($obfuscator);
    }
}