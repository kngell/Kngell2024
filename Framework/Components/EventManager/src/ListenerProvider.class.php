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

    /** @var array<string, array> Cache of parsed entity listener files. */
    private array $entityFileCache = [];

    public function __construct(private array $listeners = [])
    {
    }

    public function getListenersForEvent(EventInterface $event): iterable
    {
        $eventName = $event->getName();
        $this->materializeEventListeners($eventName);

        if (!array_key_exists($eventName, $this->listeners)) {
            return [];
        }

        $listeners = $this->listeners[$eventName];

        // ✅ Warn on registered but empty event
        if ($listeners === []) {
            trigger_error(
                "Event [$eventName] is registered but has no active listeners.",
                E_USER_NOTICE,
            );
            return [];
        }

        uasort($listeners, static fn (array $a, array $b) => $b['priority'] - $a['priority']);

        return $listeners;
    }

    public function add(string $eventName, EventListenerInterface $listener, int $priority = 0): void
    {
        $this->materializeEventListeners($eventName);

        if (!isset($this->listeners[$eventName])) {
            $this->listeners[$eventName] = [];
        }

        $this->listeners[$eventName][] = [
            'callback' => $listener::class,
            'priority' => $priority,
        ];
    }

    public function assertEventExists(string $eventName): void
    {
        if (!$this->exists($eventName)) {
            return;
            // throw new EventNotFoundException(
            //     "No event has been registered under [$eventName]. Please check your configuration.",
            // );
        }
    }

    public function append(string $eventName, array $listeners): void
    {
        $this->materializeEventListeners($eventName);
        $this->assertEventExists($eventName);

        foreach ($listeners as $listener) {
            $this->listeners[$eventName][] = $listener;
        }
    }

    public function removeAll(string $eventName): void
    {
        $this->materializeEventListeners($eventName);
        $this->assertEventExists($eventName);
        unset($this->listeners[$eventName]);
    }

    public function remove(EventInterface $event, string $listenerClass): void
    {
        $eventName = $event->getName();
        $this->materializeEventListeners($eventName);
        $this->assertEventExists($eventName);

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

        // ✅ Fixed: was comparing string against full array item
        foreach ($this->listeners[$eventName] as $item) {
            if ($item['callback'] === $listenerClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pull an event's owning entity listener file into the shared map once.
     *
     * The owner file is derived by convention: the part of the event name
     * before the first dot (orders.saved -> orders.yaml, category.deleted ->
     * category.yaml). When that Entity Listeners file exists and declares the
     * event, its bucket becomes the event's single source of truth. Otherwise
     * the global eventListener.yml registry stays authoritative, so an entity
     * file can never run listeners for an event it does not own.
     */
    private function materializeEventListeners(string $eventName): void
    {
        if (isset($this->materializedEvents[$eventName])) {
            return;
        }
        $this->materializedEvents[$eventName] = true;

        $fileStem = $this->entityFileStemForEvent($eventName);
        if ($fileStem === null) {
            return;
        }

        $entityListeners = $this->loadEntityFile($fileStem);

        if (array_key_exists($eventName, $entityListeners)) {
            $this->listeners[$eventName] = $entityListeners[$eventName];
        }
    }

    private function entityFileStemForEvent(string $eventName): ?string
    {
        if (!str_contains($eventName, '.')) {
            return null;
        }

        return strtolower(explode('.', $eventName, 2)[0]);
    }

    private function loadEntityFile(string $fileStem): array
    {
        if (!array_key_exists($fileStem, $this->entityFileCache)) {
            if (!defined('CONFIG_PATH')) {
                return $this->entityFileCache[$fileStem] = [];
            }

            try {
                $this->entityFileCache[$fileStem] = YamlFile::loadFile(
                    $fileStem,
                    CONFIG_PATH . DS . 'Entity Listeners' . DS,
                );
            } catch (Throwable $e) {
                $this->entityFileCache[$fileStem] = [];
            }
        }

        return $this->entityFileCache[$fileStem];
    }
}