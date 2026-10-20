<?php

declare(strict_types=1);

class Flash implements FlashInterface
{
    use SessionTrait;

    protected const FLASH_KEY = 'flash_message';
    protected const INPUT_KEY = 'old_input';
    protected const FLAG_KEY = 'flag_key';
    protected const DEFAULT_DURATION = 5000;

    protected string $flashKey;
    protected string $flagKey;
    protected SessionInterface $session;

    public function __construct(SessionInterface $session, ?string $flashKey = null, ?string $flagKey = null)
    {
        $this->session = $session;
        $this->flashKey = $flashKey ?? self::FLASH_KEY;
        $this->flagKey = $flagKey ?? self::FLAG_KEY;
    }

    public function setSession(SessionInterface $session): self
    {
        $this->session = $session;
        return $this;
    }

    // ───────────────────────────────────────────────────────────
    // Flash messages
    // ───────────────────────────────────────────────────────────

    /**
     * @param string           $message
     * @param MessageType|null $type
     * @param array|FeedbackOptions $options {
     *
     *     @var string|null $title         Optional bold title.
     *     @var int|null    $duration      Auto-dismiss in ms. null/0 = sticky.
     *     @var bool        $dismissible   Show close button. Default true.
     *     @var bool        $showProgress  Show countdown bar. Default true if duration > 0.
     *     @var array       $extra         Arbitrary metadata.
     * }
     */
    public function add(string $message, ?MessageType $type = null, array|FeedbackOptions $options = []): void
    {
        if ($options instanceof FeedbackOptions) {
            $options = $options->toArray();
        }
        $type = $type ?? MessageType::SUCCESS;

        $defaultDuration = match ($type) {
            MessageType::ERROR => null, // errors stick by default
            MessageType::WARNING => self::DEFAULT_DURATION,
            default => self::DEFAULT_DURATION,
        };

        $duration = $options['duration'] ?? $defaultDuration;
        $showProgress = ($options['showProgress'] ?? true) && !empty($duration);

        $payload = [
            'type' => $type->value,
            'message' => $message,
            'title' => $options['title'] ?? null,
            'duration' => $duration,
            'dismissible' => $options['dismissible'] ?? true,
            'showProgress' => $showProgress,
            'extra' => $options['extra'] ?? [],
            'created_at' => time(),
        ];

        $current = $this->session->exists($this->flashKey)
            ? (array) $this->session->get($this->flashKey)
            : [];

        $current[] = $payload;

        $this->session->set($this->flashKey, $current);
    }

    public function addFlag(FlashFlagKey $flag): void
    {
        $flags = $this->session->exists($this->flagKey)
            ? (array) $this->session->get($this->flagKey)
            : [];

        $flagValue = $flag->value;
        if (!in_array($flagValue, $flags, true)) {
            $flags[] = $flagValue;
            $this->session->set($this->flagKey, $flags);
        }
    }

    public function hasFlag(FlashFlagKey $flag): bool
    {
        if (!$this->session->exists($this->flagKey)) {
            return false;
        }

        $flags = (array) $this->session->get($this->flagKey);
        return in_array($flag->value, $flags, true);
    }

    /** @return array<int, string> */
    public function getAllFlags(): array
    {
        if (!$this->session->exists($this->flagKey)) {
            return [];
        }
        return array_values((array) $this->session->get($this->flagKey));
    }

    public function consumeFlag(FlashFlagKey $flag): bool
    {
        if (!$this->session->exists($this->flagKey)) {
            return false;
        }

        $flags = (array) $this->session->get($this->flagKey);
        $flagValue = $flag->value;
        $found = in_array($flagValue, $flags, true);

        if ($found) {
            $flags = array_values(array_filter(
                $flags,
                static fn ($f) => $f !== $flagValue,
            ));

            if (empty($flags)) {
                $this->session->delete($this->flagKey);
            } else {
                $this->session->set($this->flagKey, $flags);
            }
        }

        return $found;
    }

    /**
     * Consume all flash messages (returns and clears them).
     *
     * @return array<int, array<string, mixed>>
     */
    public function get(): array
    {
        if (!$this->session->exists($this->flashKey)) {
            return [];
        }

        $messages = (array) $this->session->flush($this->flashKey);

        if ($this->isLegacyMessage($messages)) {
            $messages = [$this->normalizeLegacyMessage($messages)];
        }

        return array_values($messages);
    }

    /**
     * Peek at flash messages without consuming.
     *
     * @return array<int, array<string, mixed>>
     */
    public function peek(): array
    {
        if (!$this->session->exists($this->flashKey)) {
            return [];
        }

        $messages = (array) $this->session->get($this->flashKey);

        if ($this->isLegacyMessage($messages)) {
            $messages = [$this->normalizeLegacyMessage($messages)];
        }

        return array_values($messages);
    }

    public function has(): bool
    {
        return $this->session->exists($this->flashKey)
            && !empty($this->session->get($this->flashKey));
    }

    // ───────────────────────────────────────────────────────────
    // Generic per-key data
    // ───────────────────────────────────────────────────────────

    public function addData(string $key, array $data = []): void
    {
        $this->session->set($this->dataKey($key), $data);
    }

    public function peekData(string $key): ?array
    {
        if (!$this->session->exists($this->dataKey($key))) {
            return null;
        }

        $data = $this->session->get($this->dataKey($key));
        return is_array($data) ? $data : null;
    }

    /** @return array<int|string, mixed> */
    public function getData(string $key): array
    {
        $data = $this->session->flush($this->dataKey($key));
        return is_array($data) ? $data : [];
    }

    public function removeData(string $key): void
    {
        $this->session->delete($this->dataKey($key));
    }

    public function hasData(string $key): bool
    {
        return $this->session->exists($this->dataKey($key));
    }

    // ───────────────────────────────────────────────────────────
    // Form data
    // ───────────────────────────────────────────────────────────

    public function addFormData(
        string $formAction,
        array $postData = [],
        array $formErrors = [],
        array $fileData = [],
    ): void {
        $formKey = $this->formKey($formAction);

        $this->session->set($formKey . '_values', $postData);
        $this->session->set($formKey . '_errors', $formErrors);
        $this->session->set($formKey . '_files', $fileData);
    }

    /** @return array{values: array, errors: array, files: array} */
    public function getFormData(string $formAction): array
    {
        $formKey = $this->formKey($formAction);

        return [
            'values' => $this->pullArray($formKey . '_values'),
            'errors' => $this->pullArray($formKey . '_errors'),
            'files' => $this->pullArray($formKey . '_files'),
        ];
    }

    public function flush(?string $key = null): array
    {
        $targetKey = $key ?? self::INPUT_KEY;
        return $this->pullArray($targetKey);
    }

    public function getSession(): SessionInterface
    {
        return $this->session;
    }

    // ───────────────────────────────────────────────────────────
    // Internal helpers
    // ───────────────────────────────────────────────────────────

    private function pullArray(string $key): array
    {
        $data = $this->session->flush($key);
        return is_array($data) ? $data : [];
    }

    private function dataKey(string $key): string
    {
        return 'data_' . $this->normalizeKey($key) . '_flash_data';
    }

    private function formKey(string $formAction): string
    {
        return 'form_' . $this->normalizeKey($formAction);
    }

    private function normalizeKey(string $key): string
    {
        return hash('xxh128', trim($key, " \t\n\r\0\x0B/" . DIRECTORY_SEPARATOR));
    }

    private function isLegacyMessage(array $data): bool
    {
        return !array_is_list($data)
            && isset($data['message'], $data['type']);
    }

    private function normalizeLegacyMessage(array $legacy): array
    {
        $type = $legacy['type'] instanceof MessageType
            ? $legacy['type']->value
            : (string) $legacy['type'];

        $duration = $type === MessageType::ERROR->value
            ? null
            : self::DEFAULT_DURATION;

        return [
            'type' => $type,
            'message' => (string) $legacy['message'],
            'title' => null,
            'duration' => $duration,
            'dismissible' => true,
            'showProgress' => $duration !== null,
            'extra' => [],
            'created_at' => time(),
        ];
    }
}