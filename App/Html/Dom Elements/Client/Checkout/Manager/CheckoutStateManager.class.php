<?php

declare(strict_types=1);

final class CheckoutStateManager
{
    private const string STATE_KEY = 'checkout_state';

    public function __construct(
        private readonly SessionInterface $session,
    ) {
    }

    public function getState(): CheckoutState
    {
        $data = $this->session->get(self::STATE_KEY, []);
        return new CheckoutState($data);
    }

    public function saveState(CheckoutState $state): void
    {
        $this->session->set(self::STATE_KEY, $state->toArray());
    }

    public function updateState(callable $updater): CheckoutState
    {
        $state = $this->getState();
        $updatedState = $updater($state);
        $this->saveState($updatedState);
        return $updatedState;
    }

    public function clear(): void
    {
        $this->session->delete(self::STATE_KEY);
    }
}