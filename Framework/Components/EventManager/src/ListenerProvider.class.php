<?php

declare(strict_types=1);

final class ListenerProvider implements ListenerProviderInterface
{
    /**
     * Per-event lock so each event's entity-scoped file is resolved once.
     *
     * @var array<string, true>
     */
    private array $materializedEvents = [];

    /** @var array<string, array<string, array>> Cache of parsed entity listener files. */
    private array $entityFileCache = [];

    public function __construct(private array $listeners = [])
    {
    }

    /**
     * @return array<int, array{callback: string, priority: int}>
     */
    public function getListenersForEvent(EventInterface $event): iterable
    {
        $eventName = $event->getName();
        $this->materializeEventListeners($eventName);

        if (!array_key_exists($eventName, $this->listeners)) {
            return [];
        }

        $listeners = $this->listeners[$eventName];

        if ($listeners === []) {
            trigger_error(
                "Event [$eventName] is registered but has no active listeners.",
                E_USER_NOTICE,
            );
            return [];
        }

        // Convention: HIGHER priority = runs EARLIER.
        uasort(
            $listeners,
            static fn (array $a, array $b): int => ($b['priority'] ?? 0) <=> ($a['priority'] ?? 0),
        );

        return $listeners;
    }

    public function add(string $eventName, EventListenerInterface $listener, int $priority = 0): void
    {
        $this->materializeEventListeners($eventName);

        $this->listeners[$eventName] ??= [];
        $this->listeners[$eventName][] = [
            'callback' => $listener::class,
            'priority' => $priority,
        ];
    }

    /**
     * Add a batch of listener descriptors (typically from YAML).
     * Each entry MUST contain a 'callback' key; 'priority' is optional (default 0).
     *
     * @param array<int, array{callback: string, priority?: int}> $listeners
     */
    public function append(string $eventName, array $listeners): void
    {
        $this->materializeEventListeners($eventName);

        foreach ($listeners as $index => $listener) {
            if (!is_array($listener) || !isset($listener['callback']) || !is_string($listener['callback'])) {
                throw new InvalidListenerException(sprintf(
                    'Invalid listener entry #%s for event [%s]: missing string "callback" key.',
                    (string) $index,
                    $eventName,
                ));
            }

            $this->listeners[$eventName] ??= [];
            $this->listeners[$eventName][] = [
                'callback' => $listener['callback'],
                'priority' => (int) ($listener['priority'] ?? 0),
            ];
        }
    }

    public function removeAll(string $eventName): void
    {
        $this->materializeEventListeners($eventName);
        unset($this->listeners[$eventName]);
    }

    public function remove(EventInterface $event, string $listenerClass): void
    {
        $eventName = $event->getName();
        $this->materializeEventListeners($eventName);

        if (!isset($this->listeners[$eventName])) {
            return;
        }

        foreach ($this->listeners[$eventName] as $key => $item) {
            if ($item['callback'] === $listenerClass) {
                unset($this->listeners[$eventName][$key]);
                return;
            }
        }

        throw new InvalidListenerException(
            "Listener [$listenerClass] has not been registered for event [$eventName].",
        );
    }

    public function exists(string $eventName): bool
    {
        $this->materializeEventListeners($eventName);

        return array_key_exists($eventName, $this->listeners);
    }

    public function hasListener(string $eventName, string $listenerClass): bool
    {
        $this->materializeEventListeners($eventName);

        if (!isset($this->listeners[$eventName])) {
            return false;
        }

        foreach ($this->listeners[$eventName] as $item) {
            if ($item['callback'] === $listenerClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the owning entity's listener config exactly once per event.
     * Never throws: a missing/broken config file simply means "no listeners".
     */
    private function materializeEventListeners(string $eventName): void
    {
        if (isset($this->materializedEvents[$eventName])) {
            return;
        }

        try {
            $this->doMaterializeEventListeners($eventName);
        } finally {
            // Mark as resolved regardless of outcome so we never re-attempt
            // on a broken file within the same request.
            $this->materializedEvents[$eventName] = true;
        }
    }

    private function doMaterializeEventListeners(string $eventName): void
    {
        $fileStem = $this->entityFileStemForEvent($eventName);
        if ($fileStem === null) {
            return;
        }

        $entityListeners = $this->loadEntityFile($fileStem);

        // Legacy alias: orders.yaml owns both `orders.*` and `order.*`
        if ($entityListeners === [] && $fileStem === 'order') {
            $entityListeners = $this->loadEntityFile('orders');
        } elseif ($entityListeners === [] && $fileStem === 'orders') {
            $entityListeners = $this->loadEntityFile('order');
        }

        if ($entityListeners === []) {
            return;
        }

        $normalizedEvent = strtolower($eventName);

        $bucket = $entityListeners[$normalizedEvent]
            ?? $entityListeners[$eventName]
            ?? null;

        if ($bucket === null || $bucket === []) {
            // Do NOT register an empty bucket. An event with no listeners
            // should simply not appear in $this->listeners so that the
            // dispatcher's "no listeners" path stays cheap.
            return;
        }

        $this->listeners[$eventName] = $bucket;
    }

    private function entityFileStemForEvent(string $eventName): ?string
    {
        if (!str_contains($eventName, '.')) {
            return null;
        }

        return strtolower(explode('.', $eventName, 2)[0]);
    }

    /**
     * @return array<string, array<int, array{callback: string, priority: int}>>
     */
    private function loadEntityFile(string $fileStem): array
    {
        if (array_key_exists($fileStem, $this->entityFileCache)) {
            return $this->entityFileCache[$fileStem];
        }

        if (!defined('CONFIG_PATH')) {
            return $this->entityFileCache[$fileStem] = [];
        }

        // 1) New location: App/Config/Entities/<stem>.yaml with `listeners:` block
        $raw = $this->tryLoadYaml($fileStem, 'Entities');
        if ($raw !== null) {
            $normalized = $this->normalizeListenerMap($raw);
            if ($normalized !== []) {
                return $this->entityFileCache[$fileStem] = $normalized;
            }
        }

        // 2) Legacy: App/Config/Entity Listeners/<stem>.yaml (flat map)
        $raw = $this->tryLoadYaml($fileStem, 'Entity Listeners');
        if ($raw !== null) {
            $normalized = $this->normalizeListenerMap($raw);
            return $this->entityFileCache[$fileStem] = $normalized;
        }

        return $this->entityFileCache[$fileStem] = [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tryLoadYaml(string $fileStem, string $subDir): ?array
    {
        try {
            $raw = YamlFile::loadFile(
                $fileStem,
                CONFIG_PATH . DS . $subDir . DS,
            );
        } catch (Throwable) {
            return null;
        }

        return is_array($raw) ? $raw : null;
    }

    /**
     * Accepts either:
     *   - { listeners: { event.name: [ ... ] } }   ← new embedded shape
     *   - { event.name: [ ... ] }                  ← flat event map (BC)
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, array<int, array{callback: string, priority: int}>>
     */
    private function normalizeListenerMap(array $raw): array
    {
        $source = [];

        if (isset($raw['listeners']) && is_array($raw['listeners'])) {
            $source = $raw['listeners'];
        } else {
            foreach ($raw as $key => $value) {
                if (is_string($key) && str_contains($key, '.')) {
                    $source[$key] = $value;
                }
            }
        }

        if ($source === []) {
            return [];
        }

        $normalized = [];

        foreach ($source as $eventName => $entries) {
            if (!is_string($eventName) || !is_array($entries)) {
                continue;
            }

            $clean = [];
            foreach ($entries as $entry) {
                if (!is_array($entry) || !isset($entry['callback']) || !is_string($entry['callback'])) {
                    continue;
                }
                $clean[] = [
                    'callback' => $entry['callback'],
                    'priority' => (int) ($entry['priority'] ?? 0),
                ];
            }

            if ($clean !== []) {
                $normalized[strtolower($eventName)] = $clean;
            }
        }

        return $normalized;
    }
}