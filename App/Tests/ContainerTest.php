<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContainerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container();
    }

    // ============================================================
    // 1. BINDINGS
    // ============================================================

    #[Test]
    public function bindAbstractToConcreteReturnsConcrete(): void
    {
        $this->container->bind(DataPersistenceServiceInterface::class, DataPersistenceService::class);

        $instance = $this->container->resolve(DataPersistenceServiceInterface::class);

        self::assertInstanceOf(DataPersistenceService::class, $instance);
    }

    #[Test]
    public function bindingWithoutArgumentsResolvesConcreteClass(): void
    {
        $this->container->bind(OrderService::class);

        $instance = $this->container->resolve(OrderService::class);

        self::assertInstanceOf(OrderService::class, $instance);
    }

    // ============================================================
    // 2. SINGLETONS
    // ============================================================

    #[Test]
    public function singletonReturnsSameInstance(): void
    {
        $this->container->singleton(ServiceA::class);

        $a = $this->container->resolve(ServiceA::class);
        $b = $this->container->resolve(ServiceA::class);

        self::assertSame($a, $b);
    }

    #[Test]
    public function nonSharedBindingReturnsNewInstances(): void
    {
        $this->container->bind(ServiceA::class, ServiceA::class, shared: false);

        $a = $this->container->resolve(ServiceA::class);
        $b = $this->container->resolve(ServiceA::class);

        self::assertNotSame($a, $b);
    }

    // ============================================================
    // 3. FACTORY & CLOSURE BINDINGS
    // ============================================================

    #[Test]
    public function factoryBindingReturnsWhateverTheFactoryProduces(): void
    {
        $this->container->factory(
            ServiceA::class,
            fn () => new ServiceA('from-factory'),
        );

        $instance = $this->container->resolve(ServiceA::class);

        self::assertSame('from-factory', $instance->getSource());
    }

    #[Test]
    public function closureBindingIsInvokedWithContainer(): void
    {
        $this->container->bind(
            SomeInterface::class,
            fn (Container $c) => new DefaultImpl(),
        );

        self::assertInstanceOf(
            DefaultImpl::class,
            $this->container->resolve(SomeInterface::class),
        );
    }

    // ============================================================
    // 4. ALIASES
    // ============================================================

    #[Test]
    public function aliasResolvesToSameInstance(): void
    {
        $this->container->singleton(ServiceA::class);
        $this->container->alias(ServiceA::class, 'service.a');

        $viaClass = $this->container->resolve(ServiceA::class);
        $viaAlias = $this->container->resolve('service.a');

        self::assertSame($viaClass, $viaAlias);
    }

    #[Test]
    public function isBoundReturnsTrueForAlias(): void
    {
        $this->container->bind(ServiceA::class);
        $this->container->alias(ServiceA::class, 'service.a');

        self::assertTrue($this->container->isBound('service.a'));
    }

    // ============================================================
    // 5. TAGGED SERVICES — EAGER
    // ============================================================

    #[Test]
    public function taggedReturnsAllTaggedInstances(): void
    {
        $this->container->bind(HandlerA::class);
        $this->container->bind(HandlerB::class);
        $this->container->tag(HandlerA::class, 'handlers');
        $this->container->tag(HandlerB::class, 'handlers');

        $handlers = $this->container->tagged('handlers');

        self::assertCount(2, $handlers);
        self::assertInstanceOf(HandlerA::class, $handlers[0]);
        self::assertInstanceOf(HandlerB::class, $handlers[1]);
    }

    #[Test]
    public function taggedReturnsEmptyArrayForUnknownTag(): void
    {
        self::assertSame([], $this->container->tagged('nonexistent'));
    }

    // ============================================================
    // 6. TAGGED SERVICES — VARIADIC / LAZY  (regression guard)
    // ============================================================

    #[Test]
    public function variadicTaggedInjectionFillsAllImplementations(): void
    {
        $this->container->bind(HandlerA::class);
        $this->container->bind(HandlerB::class);
        $this->container->tag(HandlerA::class, HandlerInterface::class);
        $this->container->tag(HandlerB::class, HandlerInterface::class);

        $aggregator = $this->container->resolve(HandlerAggregator::class);

        self::assertCount(2, $aggregator->getHandlers());
    }

    #[Test]
    public function variadicInjectionWithNoTagsReturnsEmpty(): void
    {
        $aggregator = $this->container->resolve(HandlerAggregator::class);

        self::assertCount(0, $aggregator->getHandlers());
    }

    // ============================================================
    // 7. CONTEXTUAL BINDINGS
    // ============================================================

    #[Test]
    public function contextualBindingOverridesDefault(): void
    {
        $this->container->bind(SomeInterface::class, DefaultImpl::class);
        $this->container
            ->when(SomeConsumer::class)
            ->needs(SomeInterface::class)
            ->give(SpecialImpl::class);

        $consumer = $this->container->resolve(SomeConsumer::class);

        self::assertInstanceOf(SpecialImpl::class, $consumer->getDependency());
    }

    #[Test]
    public function directResolutionIgnoresContextualBinding(): void
    {
        $this->container->bind(SomeInterface::class, DefaultImpl::class);
        $this->container
            ->when(SomeConsumer::class)
            ->needs(SomeInterface::class)
            ->give(SpecialImpl::class);

        $direct = $this->container->resolve(SomeInterface::class);

        self::assertInstanceOf(DefaultImpl::class, $direct);
    }

    // ============================================================
    // 8. GLOBAL PARAMETERS
    // ============================================================

    #[Test]
    public function globalParameterInjectedByName(): void
    {
        $this->container->setGlobalParameters(['configPath' => '/some/path']);

        $service = $this->container->resolve(ServiceWithConfigPath::class);

        self::assertSame('/some/path', $service->getConfigPath());
    }

    #[Test]
    public function globalParameterDoesNotShadowClassTypedParameter(): void
    {
        // This is the "$routes" regression.
        $this->container->setGlobalParameters([
            'routes' => ['array', 'of', 'routes'],
        ]);

        $routes = new FakeEntityRoutes();
        $this->container->instance(FakeEntityRoutes::class, $routes);

        $consumer = $this->container->resolve(SomeConsumerWithRoutes::class);

        self::assertSame($routes, $consumer->getRoutes());
    }

    // ============================================================
    // 9. NAMED BINDING PARAMETERS
    // ============================================================

    #[Test]
    public function namedBindingParameterIsInjected(): void
    {
        $this->container->bind(
            ServiceWithArgs::class,
            ServiceWithArgs::class,
            shared: false,
            parameters: ['name' => 'from-binding'],
        );

        $instance = $this->container->resolve(ServiceWithArgs::class);

        self::assertSame('from-binding', $instance->getName());
    }

    // ============================================================
    // 10. POSITIONAL BINDING PARAMETERS (regression guard)
    // ============================================================

    #[Test]
    public function positionalBindingParameterIsInjected(): void
    {
        // Regression for DatabaseEnvironmentConfig-style bindings:
        //   [closure, 'mysql'] → positional parameter 1
        $this->container->bind(ServiceWithArgs::class, [
            null,
            'positional-value',
        ]);

        $instance = $this->container->resolve(ServiceWithArgs::class);

        self::assertSame('positional-value', $instance->getName());
    }

    // ============================================================
    // 11. EXPLICIT OVERRIDES
    // ============================================================

    #[Test]
    public function explicitOverrideByNameBeatsBindingParameters(): void
    {
        $this->container->bind(
            ServiceWithArgs::class,
            ServiceWithArgs::class,
            shared: false,
            parameters: ['name' => 'from-binding'],
        );

        $instance = $this->container->resolve(
            ServiceWithArgs::class,
            ['name' => 'from-explicit'],
        );

        self::assertSame('from-explicit', $instance->getName());
    }

    // ============================================================
    // 12. AUTO-WIRING TOGGLE
    // ============================================================

    #[Test]
    public function autoWiringResolvesUnboundConcreteClass(): void
    {
        $instance = $this->container->resolve(ServiceWithDependency::class);

        self::assertInstanceOf(ServiceWithDependency::class, $instance);
    }

    #[Test]
    public function autoWiringDisabledThrowsForUnboundClass(): void
    {
        $this->container->setAutoWiring(false);

        $this->expectException(ContainerException::class);

        $this->container->resolve(ServiceWithDependency::class);
    }

    // ============================================================
    // 13. NULLABLE PARAMETERS
    // ============================================================

    #[Test]
    public function nullableParameterWithoutBindingIsNull(): void
    {
        $instance = $this->container->resolve(NullableConsumer::class);

        self::assertNull($instance->getDependency());
    }

    // ============================================================
    // 14. UNION TYPES
    // ============================================================

    #[Test]
    public function unionTypeParameterResolvesFirstBoundType(): void
    {
        $this->container->bind(DefaultImpl::class);

        $instance = $this->container->resolve(UnionConsumer::class);

        self::assertNotNull($instance->getDependency());
    }

    // ============================================================
    // 15. UNBOUND INTERFACE
    // ============================================================

    #[Test]
    public function unboundInterfaceThrows(): void
    {
        $this->expectException(ContainerException::class);

        $this->container->resolve(SomeInterface::class);
    }

    // ============================================================
    // 16. CIRCULAR DEPENDENCY
    // ============================================================

    #[Test]
    public function circularDependencyIsDetected(): void
    {
        $this->expectException(ContainerException::class);

        $this->container->resolve(CircularA::class);
    }

    // ============================================================
    // 17. CALL() — arbitrary callable with injection
    // ============================================================

    #[Test]
    public function callInjectsDependenciesIntoClosure(): void
    {
        $this->container->bind(ServiceA::class);

        $result = $this->container->call(function (ServiceA $a) {
            return get_class($a);
        });

        self::assertSame(ServiceA::class, $result);
    }

    #[Test]
    public function callInjectsDependenciesIntoCallableArray(): void
    {
        $this->container->bind(ServiceA::class);

        $target = new class () {
            public function handle(ServiceA $a): string
            {
                return get_class($a);
            }
        };

        $result = $this->container->call([$target, 'handle']);

        self::assertSame(ServiceA::class, $result);
    }

    // ============================================================
    // 18. REBOUND CALLBACKS
    // ============================================================

    #[Test]
    public function rebindingCallbackIsInvokedOnRebind(): void
    {
        $this->container->singleton(ServiceA::class);

        $called = false;
        $this->container->rebinding(ServiceA::class, function () use (&$called) {
            $called = true;
        });

        $this->container->bind(ServiceA::class, fn () => new ServiceA());
        $this->container->resolve(ServiceA::class);

        self::assertTrue($called);
    }

    // ============================================================
    // 19. HAS / IS-BOUND
    // ============================================================

    #[Test]
    public function hasReturnsTrueForBoundAbstract(): void
    {
        $this->container->bind(ServiceA::class);

        self::assertTrue($this->container->has(ServiceA::class));
    }

    #[Test]
    public function hasReturnsFalseForUnknownInterface(): void
    {
        self::assertFalse($this->container->has(SomeInterface::class));
    }

    #[Test]
    public function isBoundReturnsTrueAfterInstanceRegistration(): void
    {
        $this->container->instance(ServiceA::class, new ServiceA());

        self::assertTrue($this->container->isBound(ServiceA::class));
    }

    // ============================================================
    // 20. REMOVE / FLUSH
    // ============================================================

    #[Test]
    public function removeClearsBinding(): void
    {
        $this->container->bind(ServiceA::class);

        $this->container->remove(ServiceA::class);

        self::assertFalse($this->container->isBound(ServiceA::class));
    }

    #[Test]
    public function flushClearsEverything(): void
    {
        $this->container->bind(ServiceA::class);
        $this->container->singleton(ServiceB::class);

        $this->container->flush();

        self::assertFalse($this->container->isBound(ServiceA::class));
        self::assertFalse($this->container->isBound(ServiceB::class));
    }

    #[Test]
    public function flushReRegistersContainerItself(): void
    {
        $this->container->flush();

        self::assertSame($this->container, $this->container->resolve(Container::class));
    }

    // ============================================================
    // 21. CONTAINER SELF-BINDING
    // ============================================================

    #[Test]
    public function containerResolvesItself(): void
    {
        self::assertSame($this->container, $this->container->resolve(Container::class));
        self::assertSame($this->container, $this->container->resolve(ContainerInterface::class));
    }
}