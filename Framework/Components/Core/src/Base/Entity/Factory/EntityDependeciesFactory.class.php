<?php

declare(strict_types=1);

class EntityDependenciesFactory implements EntityDependenciesFactoryInterface
{
    private array $instances = [];
    private ?EntityFactoryInterface $entityFactory = null;

    public function __construct(
        private TypeNormalizerInterface $normalizer,
        private TypePresenterFactoryProviderInterface $presenterProvider,
        private EntityIdentityMap $identityMap,
        private RegionContextProviderInterface $provider,
    ) {
    }

    public function getTypePresenterFactory(): ?TypePresenterFactoryInterface
    {
        return $this->instances[TypePresenterFactory::class] ??= $this->presenterProvider->getPresenterFactory();
    }

    public function getTransformer(): EntityToArrayTransformerInterface
    {
        return $this->instances[EntityToArrayTransformerInterface::class] ??= $this->createTransformer();
    }

    public function getMapper(): EntityMapperInterface
    {
        return $this->instances[EntityMapperInterface::class] ??= new EntityMapper();
    }

    public function getNormalizer(): TypeNormalizerInterface
    {
        return $this->normalizer;
    }

    public function getChangeTracker(): ChangeTrackerInterface
    {
        return $this->instances[ChangeTrackerInterface::class] ??= new ChangeTracker();
    }

    public function getHydrator(): EntityHydratorInterface
    {
        return $this->instances[EntityHydratorInterface::class] ??=
            new EntityHydrator(
                $this->getNormalizer(),
                $this->getChangeTracker(),
                $this->getMapper(),
                $this->getEntityFactory(),
            );
    }

    public function getRelationManager(): EntityRelationManagerInterface
    {
        return $this->instances[EntityRelationManagerInterface::class] ??=
            new EntityRelationManager($this->getEntityFactory());
    }

    public function getEntityFactory(): EntityFactoryInterface
    {
        if ($this->entityFactory === null) {
            $this->entityFactory = new EntityFactory($this, $this->identityMap);
        }
        return $this->entityFactory;
    }

    private function createTransformer(): EntityToArrayTransformerInterface
    {
        return new EntityToArrayTransformer(
            $this->getTypePresenterFactory(),
            $this->normalizer,
            $this->provider->getRegionContext(),
        );
    }
}