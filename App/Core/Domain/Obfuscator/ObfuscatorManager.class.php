<?php

declare(strict_types=1);

class ObfuscatorManager
{
    /** @var array<string, ObfuscatorInterface> */
    private array $strategies = [];

    private string $defaultStrategy;

    public function __construct(
        private readonly ObfuscatorFactory $factory,
        ?string $defaultStrategy = null,
    ) {
        $this->defaultStrategy = $defaultStrategy
            ?? ObfuscatorConfig::getConfig()['default']
            ?? 'hashid';
    }

    public function strategy(?string $name = null): ObfuscatorInterface
    {
        $name = $name ?? $this->defaultStrategy;

        if (!isset($this->strategies[$name])) {
            $this->strategies[$name] = $this->factory->create($name);
        }

        return $this->strategies[$name];
    }

    public function current(): ObfuscatorInterface
    {
        return $this->strategy($this->defaultStrategy);
    }

    public function hasStrategy(string $name): bool
    {
        $config = ObfuscatorConfig::getConfig();
        return isset($config[$name]) && ($config[$name]['enabled'] ?? false);
    }

    public function deobfuscate(mixed $value): ?int
    {
        // if (is_int($value)) {
        //     return $value;
        // }
        if (!is_string($value) || $value === '' || $value === 'all') {
            return null;
        }
        // if (is_numeric($value)) {
        //     return (int) $value;
        // }
        if (ObfuscationUtils::isObfuscated($value)) {
            $strategyName = ObfuscationUtils::getStrategyFromPrefix($value);
            $cleanToken = ObfuscationUtils::stripPrefix($value);

            try {
                return $this->strategy($strategyName)->deobfuscate($cleanToken);
            } catch (Throwable $e) {
                return null;
            }
        }

        // Fallback for GET-sanitized tokens where `:` / `#` was stripped.
        // e.g. `hash:abc` -> `hashabc`, `enc:xyz` -> `encxyz`, `#abc` -> `abc`
        // Must be strategy-aware: don't just reinsert `hash:` blindly, try each known prefix.
        $barePrefixMap = [
            'hash' => 'hashid',
            'enc' => 'encrypt',
            'obf' => 'obfuscation',
        ];

        foreach ($barePrefixMap as $bare => $strategy) {
            if (str_starts_with($value, $bare)) {
                $payload = substr($value, strlen($bare));
                $payload = ltrim($payload, ':');
                if ($payload === '' || !$this->hasStrategy($strategy)) {
                    continue;
                }
                try {
                    $decoded = $this->strategy($strategy)->deobfuscate($payload);
                    if ($decoded !== null) {
                        return $decoded;
                    }
                } catch (Throwable $e) {
                    // try next
                }
            }
        }

        // Last resort: value is raw payload with prefix completely lost (e.g. `#g8Dnp` -> `g8Dnp`)
        // Try every enabled strategy as raw payload.
        foreach (['hashid', 'encrypt', 'obfuscation'] as $strategy) {
            if (!$this->hasStrategy($strategy)) {
                continue;
            }
            try {
                $decoded = $this->strategy($strategy)->deobfuscate($value);
                if ($decoded !== null) {
                    return $decoded;
                }
            } catch (Throwable $e) {
                // continue
            }
        }

        return null;
    }

    /**
     * @param int $value The raw ID to obfuscate
     * @param string|null $strategy The strategy to use, or null to use default
     *
     * @return string The obfuscated value with prefix
     */
    public function obfuscate(int $value, ?string $strategy = null): string
    {
        $strategy = $strategy ?? $this->defaultStrategy;
        $obfuscated = $this->strategy($strategy)->obfuscate($value);

        return ObfuscatorConfig::addPrefix($obfuscated, $strategy);
    }

    /**
     * @param int $value The raw ID to obfuscate
     * @param string $originalValue The original obfuscated value to detect format from
     *
     * @return string The obfuscated value with the same format as original
     */
    public function obfuscatePreservingFormat(int $value, string $originalValue): string
    {
        $hasColon = str_contains($originalValue, ':');

        $strategy = ObfuscationUtils::getStrategyFromPrefix($originalValue);

        return $this->obfuscate($value, $strategy);
    }

    public function isObfuscated(mixed $value): bool
    {
        return ObfuscationUtils::isObfuscated($value);
    }
}
