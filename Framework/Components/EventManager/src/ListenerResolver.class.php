<?php

declare(strict_types=1);

final class ListenerResolver implements ListenerResolverInterface
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    public function resolve(string $class): EventListenerInterface
    {
        try {
            $object = $this->container->get($class);
        } catch (BaseNotFoundException $e) {
            throw new InvalidListenerException(
                "No binding found in container for listener [$class].",
                previous: $e,
            );
        }

        if (!$object instanceof EventListenerInterface) {
            throw new InvalidListenerException(
                sprintf(
                    'Class [%s] was resolved but does not implement %s (got %s).',
                    $class,
                    EventListenerInterface::class,
                    get_debug_type($object),
                ),
            );
        }

        return $object;
    }
}