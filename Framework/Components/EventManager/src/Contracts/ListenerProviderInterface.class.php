<?php

declare(strict_types=1);

interface ListenerProviderInterface
{
    /**
     * Return listeners registered for the given event, sorted by priority.
     * Higher priority runs first. Returns an empty iterable when no listeners
     * are registered — dispatching is always safe.
     *
     * @return iterable<array{callback: class-string<EventListenerInterface>, priority: int}>
     */
    public function getListenersForEvent(EventInterface $event): iterable;

    public function add(string $eventName, EventListenerInterface $listener, int $priority = 0): void;

    /**
     * Append multiple pre-built listener definitions to an event.
     * Each entry must be: ['callback' => FQCN, 'priority' => int].
     * Entries missing 'callback' throw InvalidListenerException.
     *
     * @param array<int, array{callback: class-string<EventListenerInterface>, priority?: int}> $listeners
     */
    public function append(string $eventName, array $listeners): void;

    public function removeAll(string $eventName): void;

    public function remove(EventInterface $event, string $listenerClass): void;

    public function exists(string $eventName): bool;

    public function hasListener(string $eventName, string $listenerClass): bool;
}