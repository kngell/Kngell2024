<?php

declare(strict_types=1);

final class FlashMessageDTO
{
    public function __construct(
        public readonly string $type,
        public readonly string $message,
        public readonly ?string $title = null,
        public readonly ?int $duration = null,
        public readonly bool $dismissible = true,
        public readonly bool $showProgress = false,
        public readonly array $extra = [],
        public readonly ?string $kind = null,
        public readonly ?string $strategy = null,
        public readonly ?string $placement = null,
    ) {
    }

    public function isError(): bool
    {
        return $this->type === MessageType::ERROR->value;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'message' => $this->message,
            'title' => $this->title,
            'duration' => $this->duration,
            'dismissible' => $this->dismissible,
            'showProgress' => $this->showProgress,
            'extra' => $this->extra,
            'kind' => $this->kind,
            'strategy' => $this->strategy,
            'placement' => $this->placement,
        ];
    }

    /**
     * Build a DTO from the array shape stored by Flash::add()
     * or emitted by FeedbackOptions::toArray().
     *
     * Composition fields (kind/strategy/placement) are optional; the SSR
     * path never populates them and the AJAX path may omit them.
     * Unknown values fall through as null — no throw.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type:         $data['type'] ?? 'info',
            message:      $data['message'] ?? '',
            title:        $data['title'] ?? null,
            duration:     isset($data['duration']) ? (int) $data['duration'] : null,
            dismissible:  $data['dismissible'] ?? true,
            showProgress: ($data['showProgress'] ?? false) && !empty($data['duration']),
            extra:        $data['extra'] ?? [],
            kind:         self::tryEnumValue(ChannelKind::class, $data['kind'] ?? null),
            strategy:     self::tryEnumValue(ChannelStrategy::class, $data['strategy'] ?? null),
            placement:    self::tryEnumValue(PlacementStrategy::class, $data['placement'] ?? null),
        );
    }

    /**
     * Build directly from a MessageType + message (convenience for ad-hoc use).
     * Composition fields default to null; callers pass them explicitly when
     * they want to override the client's scenario preset.
     */
    public static function from(
        MessageType $type,
        string $message,
        ?string $title = null,
        ?int $duration = null,
        bool $dismissible = true,
        bool $showProgress = true,
        array $extra = [],
        ?ChannelKind $kind = null,
        ?ChannelStrategy $strategy = null,
        ?PlacementStrategy $placement = null,
    ): self {
        return new self(
            type:         $type->value,
            message:      $message,
            title:        $title,
            duration:     $duration,
            dismissible:  $dismissible,
            showProgress: $showProgress && !empty($duration),
            extra:        $extra,
            kind:         $kind?->value,
            strategy:     $strategy?->value,
            placement:    $placement?->value,
        );
    }

    /**
     * Resolve a backed enum case to its string value, or null.
     *
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enumClass
     */
    private static function tryEnumValue(string $enumClass, mixed $value): ?string
    {
        if ($value === null || !is_string($value)) {
            return null;
        }
        return $enumClass::tryFrom($value)?->value;
    }
}
