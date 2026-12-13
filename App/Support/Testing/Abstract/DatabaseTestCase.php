<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Base class for DB-backed inventory tests.
 *
 * Safety contract — both must hold before ANY destructive operation:
 *   1. APP_ENV must be 'test'
 *   2. The connected database name must end in '_test'
 *
 * Truncation scope: only the leaf tables this suite writes
 * (`stock_item`, `stock_item_event`). FK targets (warehouse, user, product,
 * stock_event, stock_movement, stock_level) persist across tests so the
 * FK chain and read-side caches stay valid.
 */
abstract class DatabaseTestCase extends TestCase
{
    private const TABLES_TO_TRUNCATE = [
        'stock_item_event',
        'stock_item',
        'stock_movement',
        'stock_event',
        'stock_level',
    ];

    protected App $app;
    protected EntityManagerInterface $em;
    protected StockItemModel $itemModel;
    protected StockItemEventModel $eventsModel;
    protected StockEventModel $stockEventModel;
    protected StockMovementModel $movementModel;
    protected ProductModel $productModel;
    protected WarehouseModel $warehouseModel;
    protected UserModel $userModel;
    protected StockEventService $stockEventService;
    protected WarehouseService $warehouseService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = App::getInstance();
        $this->em = $this->app->get(EntityManagerInterface::class);

        $this->assertTestEnvironment();

        $this->itemModel = $this->app->get(StockItemModel::class);
        $this->eventsModel = $this->app->get(StockItemEventModel::class);
        $this->stockEventModel = $this->app->get(StockEventModel::class);
        $this->movementModel = $this->app->get(StockMovementModel::class);
        $this->productModel = $this->app->get(ProductModel::class);
        $this->warehouseModel = $this->app->get(WarehouseModel::class);
        $this->userModel = $this->app->get(UserModel::class);
        $this->stockEventService = $this->app->get(StockEventService::class);
        $this->warehouseService = $this->app->get(WarehouseService::class);
    }

    protected function tearDown(): void
    {
        $this->truncateTables();

        // Clear identity maps — otherwise cached entities from a previous
        // test point to rows that no longer exist (or were replaced by a
        // different row with the same auto-increment id after truncation).
        $this->itemModel->clearState();
        $this->eventsModel->clearState();
        $this->stockEventModel->clearState();
        $this->movementModel->clearState();
        $this->productModel->clearState();
        $this->warehouseModel->clearState();
        $this->userModel->clearState();

        $this->stockEventService->clearAllCaches();
        $this->warehouseService->clearAllCaches();

        parent::tearDown();
    }

    // ── FK chain builders (service-first, model-on-miss) ────────

    protected function ensureWarehouse(int $preferredId = 1): int
    {
        /** @var WarehouseResponse */
        $response = $this->warehouseService->get("warehouse:{$preferredId}");
        $id = $response->getWarehouseId();
        if ($id !== null) {
            return $id;
        }

        $result = $this->warehouseModel->insert(
            ['id' => $preferredId, 'name' => 'Test Warehouse', 'code' => 'TEST-' . uniqid()],
            ['returning' => 'id'],
        );
        if (!$result->isSuccess()) {
            throw new RuntimeException('Failed to insert test warehouse.');
        }

        $id = (int) ($result->asArray()['id'] ?? 0);
        if ($id === 0) {
            throw new RuntimeException('Warehouse insert returned no id.');
        }

        $this->warehouseService->clearAllCaches();
        return $id;
    }

    protected function ensureProduct(int $preferredId = 1): int
    {
        if ($this->productModel->exists(['pdt_id' => $preferredId])) {
            return $preferredId;
        }

        $result = $this->productModel->save(
            [
                'name' => 'Test Product',
                'sku' => 'TEST-SKU-' . uniqid(),
            ],
            ['returning' => 'pdt_id'],
        );
        if (!$result->isSuccess()) {
            throw new RuntimeException('Failed to insert test product.');
        }

        $id = (int) ($result->asArray()['pdt_id'] ?? 0);
        if ($id === 0) {
            throw new RuntimeException('Product insert returned no id.');
        }
        return $id;
    }

    protected function ensureUser(int $preferredId = 1): int
    {
        if ($this->userModel->exists(['user_id' => $preferredId])) {
            return $preferredId;
        }

        $result = $this->userModel->insert([    // ← changed from save() to insert()
            'user_id' => $preferredId,
            'first_name' => 'Test',
            'last_name' => 'User',
            'user_name' => 'testuser' . $preferredId,
            'email' => 'testuser' . $preferredId . '@example.test',
            'password' => password_hash('x', PASSWORD_BCRYPT),
        ], ['returning' => 'user_id']);

        if (!$result->isSuccess()) {
            throw new RuntimeException('Failed to insert test user.');
        }

        return $result->asArray()['user_id'];
    }

    protected function ensureStockEvent(int $warehouseId, int $preferredId = 1, array $overrides = []): int
    {
        $this->stockEventService->clearAllCaches();
        /** @var StockEventResponse */
        $response = $this->stockEventService->get("stock_event:{$preferredId}");
        $entity = $response->getEntity();
        if ($entity !== null) {
            return (int) $entity->getId();
        }

        $userId = $this->ensureUser();

        $payload = array_replace([
            'event_type' => StockEventType::RECEIPT->value,
            'event_status' => 'posted',
            'warehouse_id' => $warehouseId,
            'performed_by' => $userId,
            'occurred_at' => '2026-01-01 00:00:00',
            'stock_reference_type' => 'purchase_order',
            'reference_number' => 'TEST-' . uniqid(),
        ], $overrides);

        $result = $this->stockEventModel->save($payload, ['returning' => 'id']);
        if (!$result->isSuccess()) {
            throw new RuntimeException('Failed to insert test stock_event.');
        }

        $id = (int) ($result->asArray()['id'] ?? 0);
        if ($id === 0) {
            throw new RuntimeException('Stock event insert returned no id.');
        }

        $this->stockEventService->clearAllCaches();
        return $id;
    }

    protected function ensureStockMovement(
        int $stockEventId,
        int $productId,
        int $warehouseId,
        array $overrides = [],
    ): int {
        $this->stockEventService->clearAllCaches();
        /** @var StockEventResponse */
        $response = $this->stockEventService->get("stock_event:{$stockEventId}");
        $entity = $response->getEntity();
        if ($entity !== null) {
            $movements = $entity->getMovements();
            if (!empty($movements)) {
                return (int) $movements[0]->getId();
            }
        }

        $payload = array_replace([
            'stock_event_id' => $stockEventId,
            'product_id' => $productId,
            'variant_id' => null,
            'movement_type' => 'purchase',
            'quantity' => 10,
            'previous_quantity' => 0,
            'new_quantity' => 10,
            'item_condition' => 'New',
            'warehouse_id' => $warehouseId,
            'performed_by' => $this->ensureUser(),
        ], $overrides);

        $result = $this->movementModel->save($payload, ['returning' => 'id']);
        if (!$result->isSuccess()) {
            throw new RuntimeException('Failed to insert test stock_movement.');
        }

        $id = (int) ($result->asArray()['id'] ?? 0);
        if ($id === 0) {
            throw new RuntimeException('Movement insert returned no id.');
        }

        $this->stockEventService->clearAllCaches();
        return $id;
    }

    protected function insertStockItem(array $overrides = []): int
    {
        $warehouseId = $overrides['warehouse_id'] ?? $this->ensureWarehouse();
        if (isset($overrides['warehouse_id'])) {
            $this->ensureWarehouse((int) $overrides['warehouse_id']);
        }
        $productId = $overrides['product_id'] ?? $this->ensureProduct();
        $eventId = $overrides['source_event_id']
            ?? $this->ensureStockEvent($warehouseId);
        $movementId = $overrides['source_movement_id']
            ?? $this->ensureStockMovement($eventId, $productId, $warehouseId);

        $payload = array_replace([
            'product_id' => $productId,
            'variant_id' => null,
            'warehouse_id' => $warehouseId,
            'item_condition' => 'New',
            'tracking_mode' => 'lot',
            'lot_number' => 'L-TEST-' . uniqid(),
            'lifecycle_status' => 'received',
            'quantity' => 10,
            'source_movement_id' => $movementId,
            'source_event_id' => $eventId,
            'received_at' => '2026-01-01 00:00:00',
            'unit_cost' => '5.00',
        ], $overrides);

        $save = $this->itemModel->save($payload, ['returning' => 'id']);
        if (!$save->isSuccess()) {
            throw new RuntimeException('Failed to insert test stock_item.');
        }

        // In insertStockItem:
        $rows = $save->asArray();
        return $rows['id'];
    }

    // ── Safety + truncate ───────────────────────────────────────

    private function assertTestEnvironment(): void
    {
        $env = $_ENV['APP_ENV']
            ?? $_SERVER['APP_ENV']
            ?? getenv('APP_ENV')
            ?: null;

        if ($env !== 'test') {
            throw new LogicException(
                "Refusing to run destructive test: APP_ENV='" . var_export($env, true) . "'. "
                . 'Expected "test". Check phpunit.xml <php><env name="APP_ENV" .../></php>.',
            );
        }

        $dbName = $this->em->getDatabaseName();

        if (!is_string($dbName) || !str_ends_with($dbName, '_test')) {
            throw new LogicException(
                'Refusing to run destructive test against database ' . var_export($dbName, true) . '. '
                . 'Database name must end in "_test".',
            );
        }
    }

    private function truncateTables(): void
    {
        $pdo = $this->em->getConnection()->open();

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach (self::TABLES_TO_TRUNCATE as $table) {
                $pdo->exec("TRUNCATE TABLE `{$table}`");
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}