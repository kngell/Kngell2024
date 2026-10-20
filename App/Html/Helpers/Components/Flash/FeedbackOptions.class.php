<?php

declare(strict_types=1);

/**
 * Fluent builder for feedback message options.
 *
 * Feeds both:
 *   - Flash::add()                — SSR path (session queue → FlashRenderer)
 *   - AjaxResponseTrait           — AJAX path (JSON `feedback` block)
 *
 * The five presentation fields (title, duration, dismissible, showProgress,
 * extra) are transport-agnostic. The three composition fields (kind,
 * strategy, placement) are only consulted by the AJAX path; the SSR path
 * ignores them (SSR always renders inline flash).
 *
 * Usage:
 *   FeedbackOptions::sticky()
 *       ->withTitle('Action Required')
 *       ->withKind(ChannelKind::INLINE_FLASH)
 *       ->withPlacement(PlacementStrategy::BEFORE_TABLE)
 *       ->toArray();
 *
 *   FeedbackOptions::quick(3000)->withStrategy(ChannelStrategy::DUAL)->toArray();
 *
 *   FeedbackOptions::default()->toArray(); // empty options
 */
final class FeedbackOptions
{
    private const DEFAULT_DURATION = 5000;

    private function __construct(
        private ?string $title = null,
        private ?int $duration = self::DEFAULT_DURATION,
        private bool $dismissible = true,
        private bool $showProgress = true,
        private array $extra = [],
        private ?ChannelKind $kind = null,
        private ?ChannelStrategy $strategy = null,
        private ?PlacementStrategy $placement = null,
    ) {
    }

    // ───────────────────────────────────────────────────────────
    // Presentation setters
    // ───────────────────────────────────────────────────────────

    public function withTitle(?string $title): self
    {
        $clone = clone $this;
        $clone->title = $title;
        return $clone;
    }

    public function withDuration(?int $durationMs): self
    {
        $clone = clone $this;
        $clone->duration = $durationMs;
        return $clone;
    }

    public function makeSticky(): self
    {
        $clone = clone $this;
        $clone->duration = null;
        $clone->showProgress = false;
        return $clone;
    }

    public function dismissible(bool $dismissible = true): self
    {
        $clone = clone $this;
        $clone->dismissible = $dismissible;
        return $clone;
    }

    public function showProgress(bool $show = true): self
    {
        $clone = clone $this;
        $clone->showProgress = $show;
        return $clone;
    }

    public function withExtra(array $extra): self
    {
        $clone = clone $this;
        $clone->extra = array_merge($this->extra, $extra);
        return $clone;
    }

    // ───────────────────────────────────────────────────────────
    // Composition setters
    // ───────────────────────────────────────────────────────────

    public function withKind(?ChannelKind $kind): self
    {
        $clone = clone $this;
        $clone->kind = $kind;
        return $clone;
    }

    public function withStrategy(?ChannelStrategy $strategy): self
    {
        $clone = clone $this;
        $clone->strategy = $strategy;
        return $clone;
    }

    public function withPlacement(?PlacementStrategy $placement): self
    {
        $clone = clone $this;
        $clone->placement = $placement;
        return $clone;
    }

    // ───────────────────────────────────────────────────────────
    // Output
    // ───────────────────────────────────────────────────────────

    /**
     * Convert to the array format consumed by:
     *   - Flash::add()             (SSR — ignores kind/strategy/placement)
     *   - FlashMessageDTO::fromArray()
     *   - AjaxResponseTrait        (AJAX — reads all keys)
     *
     * @return array{
     *     title: ?string,
     *     duration: ?int,
     *     dismissible: bool,
     *     showProgress: bool,
     *     extra: array,
     *     kind: ?string,
     *     strategy: ?string,
     *     placement: ?string
     * }
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'duration' => $this->duration,
            'dismissible' => $this->dismissible,
            'showProgress' => $this->showProgress && !empty($this->duration),
            'extra' => $this->extra,
            'kind' => $this->kind?->value,
            'strategy' => $this->strategy?->value,
            'placement' => $this->placement?->value,
        ];
    }

    // ───────────────────────────────────────────────────────────
    // Static factories — common patterns
    // ───────────────────────────────────────────────────────────

    public static function default(): self
    {
        return new self();
    }

    public static function sticky(): self
    {
        return new self(duration: null, showProgress: false);
    }

    public static function quick(int $durationMs = 3000): self
    {
        return new self(duration: $durationMs);
    }

    public static function persistent(int $durationMs = 10000): self
    {
        return new self(duration: $durationMs);
    }

    public static function locked(): self
    {
        return new self(dismissible: false);
    }

    /**
     * Build from an existing options array (useful for merging).
     * Composition fields are read defensively: an unknown string value
     * resolves to null rather than throwing, so stale clients can't
     * poison a valid payload.
     */
    public static function fromArray(array $options): self
    {
        return new self(
            title:        $options['title'] ?? null,
            duration:     $options['duration'] ?? self::DEFAULT_DURATION,
            dismissible:  $options['dismissible'] ?? true,
            showProgress: $options['showProgress'] ?? true,
            extra:        $options['extra'] ?? [],
            kind:         self::tryEnum(ChannelKind::class, $options['kind'] ?? null),
            strategy:     self::tryEnum(ChannelStrategy::class, $options['strategy'] ?? null),
            placement:    self::tryEnum(PlacementStrategy::class, $options['placement'] ?? null),
        );
    }

    /**
     * Attempt to resolve a backed enum from a string value.
     * Returns null for null / unknown values instead of throwing.
     *
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enumClass
     *
     * @return T|null
     */
    private static function tryEnum(string $enumClass, mixed $value): mixed
    {
        if ($value === null || !is_string($value)) {
            return null;
        }
        return $enumClass::tryFrom($value);
    }
}
