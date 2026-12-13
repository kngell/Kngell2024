<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class EnvironmentSanityTest extends TestCase
{
    public function test_app_env_is_test_during_phpunit_run(): void
    {
        self::assertSame(
            'test',
            $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV') ?: null,
            'APP_ENV must be "test". Check phpunit.xml <php><env .../></php> block.',
        );
    }

    public function test_entity_manager_points_at_test_database(): void
    {
        $em = App::getInstance()->get(EntityManagerInterface::class);
        $dbName = $em->getDatabaseName();

        self::assertIsString($dbName);
        self::assertStringEndsWith(
            '_test',
            $dbName,
            "EntityManager connects to '{$dbName}', not a _test database. "
            . 'Check database.driver YAML has mysql_test and that ContainerClassRegistrator picks it.',
        );
    }

    public function test_entity_manager_can_query(): void
    {
        $em = App::getInstance()->get(EntityManagerInterface::class);
        self::assertIsString($em->getDatabaseName());

        // Basic connectivity — query a stock table that should exist
        $result = $em->getConnection()->open()->query('SELECT 1');
        self::assertNotFalse($result);
    }
}