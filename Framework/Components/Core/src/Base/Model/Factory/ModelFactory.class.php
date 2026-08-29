<?php

declare(strict_types=1);

class ModelFactory implements ModelFactoryInterface
{
    public function __construct(
        protected EntityManagerInterface $em,
        protected EntityFactoryInterface $factory,
        private ModelContextInterface $context,
        private ModelUtilityInterface $utils,
    ) {
    }

    public function create(string $type): ModelStrategyInterface
    {
        return new $type($this->em, $this->factory, $this->context, $this->utils);
    }

    public function supports(string $type): bool
    {
        return class_exists($type);
    }
}