<?php

declare(strict_types=1);

interface HtmlDecoratorInterface extends PageComponentInterface
{
    public function getTarget(): Controller;
    public function target(PageComponentInterface $target): void;
}
