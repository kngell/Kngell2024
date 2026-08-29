<?php

declare(strict_types=1);

class Session implements SessionInterface
{
    /** @var string */
    protected const SESSION_PATTERN = '/^[a-zA-Z0-9_\.]{1,64}$/';

    protected ?SessionStorageInterface $storage;
    protected string|null $sessionIdentifier;

    /**
     * Class constructor.
     *
     * @param string $sessionIdentifier
     * @param null|SessionStorageInterface $storage
     */
    public function __construct(string|null $sessionIdentifier = null, ?SessionStorageInterface $storage = null)
    {
        if ($sessionIdentifier !== null && $this->isSessionKeyValid($sessionIdentifier) === false) {
            throw new SessionInvalidArgumentException($sessionIdentifier . ' is not a valid session name');
        }
        $this->sessionIdentifier = $sessionIdentifier;
        $this->storage = $storage;
    }

    /**
     * Return the storage object.
     *
     * @return SessionStorageInterface|null
     */
    public function getStorage(): ?SessionStorageInterface
    {
        return $this->storage;
    }

    /**
     * @param string $key
     * @param mixed $value
     *
     * @throws SessionException
     *
     * @return void
     */
    public function set(string $key, mixed $value): void
    {
        $this->ensureSessionKeyIsValid($key);
        try {
            $this->storage->SetSession($key, $value);
        } catch (Throwable $throwable) {
            throw new SessionException('An exception was thrown in retrieving the key from the session storage. ' . $throwable);
        }
    }

    public function save(): void
    {
        if ($this->storage) {
            $this->storage->save();
        }
    }

    /**
     * @param string $key
     * @param mixed $value
     *
     * @throws SessionException
     *
     * @return void
     */
    public function setArray(string $key, mixed $value): void
    {
        $this->ensureSessionKeyIsValid($key);
        try {
            $this->storage->setArraySession($key, $value);
        } catch (Throwable|SessionException $throwable) {
            throw new SessionException('An exception was thrown in retrieving the key from the session storage. ' . $throwable);
        }
    }

    /**
     * @param string $key
     * @param mixed|null $default
     *
     * @throws SessionException
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            return $this->storage->getSession($key, $default);
        } catch (Throwable $throwable) {
            throw new SessionException('An exception was thrown in retrieving the key from the session storage. ' . $throwable);
        }
    }

    /**
     * @param string $key
     *
     * @throws SessionException|Throwable
     *
     * @return bool
     */
    public function delete(string $key): bool
    {
        $this->ensureSessionKeyIsValid($key);
        try {
            $this->storage->deleteSession($key);
        } catch (Throwable $throwable) {
            throw $throwable;
        }
        return true;
    }

    /**
     * Invalidate Session
     * ===============================================.
     *
     * @return void
     */
    public function invalidate(): void
    {
        $this->storage->invalidateSession();
    }

    /**
     * Flush the session
     * ================================================.
     *
     * @param string $key
     * @param mixed $value
     *
     * @return mixed
     */
    public function flush(string $key, mixed $value = null): mixed
    {
        $this->ensureSessionKeyIsValid($key);
        try {
            return $this->storage->flushSession($key, $value);
        } catch (Throwable $th) {
            throw $th;
        }
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * @param string $key
     *
     * @throws SessionInvalidArgumentException
     *
     * @return bool
     */
    public function exists(string $key): bool
    {
        $this->ensureSessionKeyIsValid($key);
        return $this->storage->SessionExists($key);
    }

    /**
     * Get User Agent client.
     *
     * @return string
     */
    public function uagent_no_version(): string
    {
        $uagent = $_SERVER['HTTP_USER_AGENT'];
        $regx = '/\/[a-zA-z0-9.]+/';
        $newString = preg_replace($regx, '', $uagent);

        return $newString;
    }

    public function getSessionId(): string
    {
        return $this->storage->getSessionId();
    }

    /**
     * Checks whether our session key is valid according the defined regular expression.
     *
     * @param string $key
     *
     * @return bool
     */
    protected function isSessionKeyValid(string $key): bool
    {
        return preg_match(self::SESSION_PATTERN, $key) === 1;
    }

    /**
     * Checks whether we have session key.
     *
     * @param string $key
     *
     * @return void
     */
    protected function ensureSessionKeyIsvalid(string $key): void
    {
        if ($this->isSessionKeyValid($key) === false) {
            throw new SessionInvalidArgumentException($key . ' is not a valid session key');
        }
    }
}