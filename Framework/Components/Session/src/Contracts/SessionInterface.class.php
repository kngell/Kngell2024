<?php

declare(strict_types=1);

interface SessionInterface
{
    /**
     * sets a specific value to a specific key of the session.
     *
     * @param string $key   The key of the item to store.
     * @param mixed  $value The value of the item to store. Must be serializable.
     *
     * @throws SessionInvalidArgumentException MUST be thrown if the $key string is not a legal value.
     *
     * @return void
     */
    public function set(string $key, mixed $value): void;

    /**
     * Sets the specific value to a specific array key of the session.
     *
     * @param string $key   The key of the item to store.
     * @param mixed  $value The value of the item to store. Must be serializable.
     *
     * @throws SessionInvalidArgumentException MUST be thrown if the $key string is not a legal value.
     *
     * @return void
     */
    public function setArray(string $key, mixed $value): void;

    /**
     * gets/returns the value of a specific key of the session.
     *
     * @param string $key   The key of the item to store.
     * @param mixed|null $default the default value to return if the request value can't be found
     *
     * @throws SessionInvalidArgumentException MUST be thrown if the $key string is not a legal value.
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    public function getSessionId(): string;

    /**
     * Removes the value for the specified key from the session.
     *
     * @param string $key   The key of the item that will be unset.
     *
     * @throws SessionInvalidArgumentException
     *
     * @return bool
     */
    public function delete(string $key): bool;

    /**
     * Destroy the session. Along with session cookies.
     *
     * @return void
     */
    public function invalidate(): void;

    /**
     * Returns the requested value and remove it from the session.
     *
     * @param string $key - The key to retrieve and remove the value for.
     * @param null $value
     *
     * @return mixed
     */
    public function flush(string $key, $value = null): mixed;

    /**
     * Determines whether an item is present in the session.
     *
     * @param string $key The session item key.
     *
     * @throws SessionInvalidArgumentException  MUST be thrown if the $key string is not a legal value.
     *
     * @return bool
     */
    public function exists(string $key): bool;

    public function uagent_no_version(): string;

    public function regenerate(): void;

    public function save(): void;
}