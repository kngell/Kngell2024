<?php

declare(strict_types=1);

// #[AllowDynamicProperties]
abstract class AbstractHtmlDecorator implements PageComponentInterface, HtmlDecoratorInterface, RuntimeConfigurableInterface
{
    use RuntimeConfigurableTrait;

    protected PageComponentInterface $controller;

    public function __construct(PageComponentInterface|null $controller = null)
    {
        if ($controller !== null) {
            $this->controller = $controller;
        }
    }

    public function __get(string $name): mixed
    {
        if (!isset($this->controller)) {
            return null;
        }
        $getter = 'get' . ucfirst($name);
        if (method_exists($this->controller, $getter) && is_callable([$this->controller, $getter])) {
            return $this->controller->$getter();
        }
        return null;
    }

    public function __call(string $name, array $arguments): mixed
    {
        if (!isset($this->controller)) {
            throw new BadMethodCallException(sprintf('Method %s not found on %s (no wrapped controller)', $name, static::class));
        }
        // Current API only — public is_callable, no reflection fallback
        if (is_callable([$this->controller, $name])) {
            return $this->controller->$name(...$arguments);
        }
        throw new BadMethodCallException(sprintf('Method %s not found on %s', $name, static::class));
    }

    public function getTarget(): Controller
    {
        $current = $this->controller;
        while ($current instanceof HtmlDecoratorInterface) {
            $current = $current->getTarget();
        }
        /* @var Controller $current */
        return $current;
    }

    public function target(PageComponentInterface $target): void
    {
        $this->controller = $target;
    }

    public function page(): array
    {
        return $this->controller->page();
    }
}