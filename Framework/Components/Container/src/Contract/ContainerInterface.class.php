<?php

declare(strict_types=1);

interface ContainerInterface
{
    /**
     * Bind Classes, string into to container protected bindings
     * ---------------------------------------------------.
     *
     * @param string $abstract
     * @param Closure|string|null $concrete
     * @param bool $shared
     * @param mixed $parameters
     *
     * @return self
     */
    public function bind(string $abstract, Closure | string | null $concrete = null, bool $shared = false, mixed $parameters = []): self;

    /**
     * Make a unique instance of a class or Closure
     * ----------------------------------------------------.
     *
     * @param string $abstract
     * @param Closure|string|null $concrete
     * @param bool $shared
     * @param mixed $args
     *
     * @return self
     */
    public function singleton(string $abstract, Closure | string | null $concrete = null, bool $shared = true, mixed $args = []): self;

    /**
     * @param string $abstract
     * @param mixed $instance
     *
     * @return mixed
     */
    public function instance(string $abstract, mixed $instance): mixed;

    /**
     * @param string $id
     * @param mixed $args
     *
     * @return mixed
     */
    public function get(string $id, mixed $args = []): mixed;

    /**
     * Returns true if the container can return an entry for the given identifier.
     * Returns false otherwise.
     *
     * `has($id)` returning true does not mean that `get($id)` will not throw an exception.
     * It does however mean that `get($id)` will not throw a `NotFoundExceptionInterface`.
     *
     * @param string $id Identifier of the entry to look for.
     *
     * @return bool
     */
    public function has(string $id): bool;

    public function flush(): void;

    public function resolve(string $abstract, array $parameters = []): mixed;
}