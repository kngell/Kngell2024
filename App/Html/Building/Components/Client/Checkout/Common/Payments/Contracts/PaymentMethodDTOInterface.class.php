<?php

declare(strict_types=1);
interface PaymentMethodDTOInterface extends ValidatableDTOInterface, HttpDTOInterface
{
    public function getPaymentMethod(): PaymentMethod;

    public function isCardPayment(): bool;

    public function isDigitalWallet(): bool;

    public function getPaymentToken(): ?string;
}