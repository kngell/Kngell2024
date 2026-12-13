-- ============================================
-- 4. Warehouses
-- ============================================
SET
    FOREIGN_KEY_CHECKS = 0;

SET
    FOREIGN_KEY_CHECKS = 1;

DROP TABLE IF EXISTS warehouse;

CREATE TABLE
    warehouse (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        code VARCHAR(20) NOT NULL UNIQUE,
        -- Address
        address_line1 VARCHAR(255) NULL,
        address_line2 VARCHAR(255) NULL,
        city VARCHAR(100) NULL,
        state VARCHAR(50) NULL,
        postal_code VARCHAR(20) NULL,
        country_id INT UNSIGNED NULL, -- FK to countries table
        -- Contact
        phone VARCHAR(50) NULL,
        email VARCHAR(255) NULL,
        managed_by BIGINT UNSIGNED NULL, -- FK to users table
        -- Status
        is_active BOOLEAN DEFAULT TRUE,
        is_primary BOOLEAN DEFAULT FALSE,
        -- Audit
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL, -- Soft delete
        -- Indexes
        UNIQUE KEY idx_unique_code (code),
        INDEX idx_country_id (country_id),
        INDEX idx_managed_by (managed_by),
        INDEX idx_is_active (is_active),
        INDEX idx_is_primary (is_primary),
        FOREIGN KEY (country_id) REFERENCES country (id) ON DELETE SET NULL,
        FOREIGN KEY (managed_by) REFERENCES user (user_id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE warehouse
ADD COLUMN deleted_at timestamp NULL DEFAULT NULL;

-- ============================================
-- 1. Stock Levels (Current inventory)
-- ============================================
DROP TABLE IF EXISTS stock_level;

CREATE TABLE
    stock_level (
        id INT PRIMARY KEY AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        variant_id BIGINT UNSIGNED NULL,
        -- Stock counts
        quantity INT NOT NULL DEFAULT 0,
        reserved_quantity INT NOT NULL DEFAULT 0,
        available_quantity INT NOT NULL DEFAULT 0, -- (quantity - reserved_quantity)
        -- Reorder settings
        low_stock_threshold INT DEFAULT 10,
        reorder_point INT DEFAULT 20,
        reorder_quantity INT DEFAULT 50,
        -- Location
        warehouse_id INT NULL, -- Changed from NOT NULL to allow ON DELETE SET NULL
        shelf_location VARCHAR(50),
        -- Status
        stock_level_status ENUM (
            'in_stock',
            'low_stock',
            'out_of_stock',
            'discontinued'
        ) DEFAULT 'in_stock',
        is_backorder_allowed BOOLEAN DEFAULT FALSE,
        -- Audit
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_updated_by BIGINT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        -- removed duplicate updated_at
        -- Indexes
        UNIQUE KEY idx_unique_product_variant (product_id, variant_id, warehouse_id),
        INDEX idx_product_id (product_id),
        INDEX idx_variant_id (variant_id),
        INDEX idx_stock_level_status (stock_level_status),
        INDEX idx_warehouse (warehouse_id),
        -- Foreign Keys
        FOREIGN KEY (product_id) REFERENCES product (pdt_id) ON DELETE CASCADE,
        FOREIGN KEY (variant_id) REFERENCES product_variation (id) ON DELETE CASCADE,
        FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE SET NULL,
        FOREIGN KEY (last_updated_by) REFERENCES user (user_id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================
-- 2. Inventory Reservations
-- ============================================
DROP TABLE IF EXISTS inventory_reservation;

CREATE TABLE
    inventory_reservation (
        id CHAR(36) PRIMARY KEY DEFAULT (UUID ()),
        order_id INT NOT NULL,
        product_id BIGINT UNSIGNED NOT NULL,
        variant_id BIGINT UNSIGNED NULL,
        warehouse_id INT NOT NULL, -- Which warehouse stock is reserved from
        quantity INT NOT NULL,
        mouvement_status ENUM ('pending', 'confirmed', 'released', 'expired') NOT NULL DEFAULT 'pending',
        reason VARCHAR(255),
        metadata JSON,
        expires_at DATETIME NOT NULL,
        confirmed_at DATETIME,
        released_at DATETIME,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_order_id (order_id),
        INDEX idx_product_id (product_id),
        INDEX idx_warehouse_id (warehouse_id),
        INDEX idx_mouvement_status (mouvement_status),
        INDEX idx_expires_at (expires_at),
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES product (pdt_id) ON DELETE CASCADE,
        FOREIGN KEY (variant_id) REFERENCES product_variation (id) ON DELETE CASCADE,
        FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE CASCADE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================
-- 3. Stock Movements (Audit Trail)
-- ============================================
DROP TABLE IF EXISTS stock_movement;

-- ============================================
-- Stock Movements (Corrected)
-- ============================================
CREATE TABLE
    stock_movement (
        id BIGINT PRIMARY KEY AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        variant_id BIGINT UNSIGNED NULL, -- ✅ Nullable
        movement_type ENUM (
            'purchase',
            'sale',
            'return',
            'adjustment',
            'reservation',
            'release',
            'transfer',
            'write_off'
        ) NOT NULL,
        quantity INT NOT NULL,
        previous_quantity INT NOT NULL,
        new_quantity INT NOT NULL,
        reference_id VARCHAR(100) NULL, -- ✅ Nullable
        reference_type VARCHAR(50) NULL, -- ✅ Nullable
        reason VARCHAR(255) NULL, -- ✅ Nullable
        metadata JSON NULL, -- ✅ Nullable
        warehouse_id INT NOT NULL,
        performed_by BIGINT UNSIGNED NULL, -- ✅ Nullable (system actions)
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_product_id (product_id),
        INDEX idx_variant_id (variant_id),
        INDEX idx_warehouse_id (warehouse_id),
        INDEX idx_movement_type (movement_type),
        INDEX idx_reference (reference_type, reference_id),
        INDEX idx_created_at (created_at),
        FOREIGN KEY (product_id) REFERENCES product (pdt_id) ON DELETE CASCADE,
        FOREIGN KEY (variant_id) REFERENCES product_variation (id) ON DELETE CASCADE,
        FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE CASCADE,
        FOREIGN KEY (performed_by) REFERENCES user (user_id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE stock_movement
ADD COLUMN supplier_lot_ref VARCHAR(100) NULL AFTER item_condition;

ALTER TABLE stock_movement ADD INDEX idx_product_warehouse_date (product_id, warehouse_id, created_at),
ADD INDEX idx_reference_lookup (reference_type, reference_id);

ALTER TABLE stock_movement
ADD COLUMN item_visual_control ENUM ('New', 'Refurbished', 'Used', 'Damaged') NOT NULL DEFAULT 'New' AFTER reference_id;

-- Step 1: Drop all keys/constraints first
ALTER TABLE stock_movement
DROP FOREIGN KEY IF EXISTS fk_stock_movement_receipt,
DROP FOREIGN KEY IF EXISTS fk_stock_movement_event,
DROP INDEX IF EXISTS idx_stock_event,
DROP INDEX IF EXISTS idx_item_condition,
DROP COLUMN IF EXISTS receipt_id,
DROP COLUMN IF EXISTS reference_id,
DROP COLUMN IF EXISTS reference_type,
DROP COLUMN IF EXISTS currency;

-- Step 2: Add new columns
ALTER TABLE stock_movement
ADD COLUMN IF NOT EXISTS stock_event_id INT NOT NULL AFTER id,
ADD COLUMN IF NOT EXISTS item_condition ENUM ('new', 'refurbished', 'used', 'damaged') NOT NULL DEFAULT 'new';

-- Step 3: Add indexes
ALTER TABLE stock_movement ADD INDEX IF NOT EXISTS idx_stock_event (stock_event_id),
ADD INDEX IF NOT EXISTS idx_item_condition (item_condition);

-- Step 4: Add the foreign key last, now that we know it's gone
ALTER TABLE stock_movement ADD CONSTRAINT fk_stock_movement_event FOREIGN KEY (stock_event_id) REFERENCES stock_event (id) ON DELETE RESTRICT;

-- ============================================
-- 5. Stock Reorder History
-- ============================================
DROP TABLE IF EXISTS stock_reorder_history;

CREATE TABLE
    stock_reorder_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        variant_id BIGINT UNSIGNED NULL,
        reorder_type ENUM ('auto', 'manual') NOT NULL,
        quantity_ordered INT NOT NULL,
        current_stock INT NOT NULL,
        reorder_point INT NOT NULL,
        purchase_order_id INT, -- Reference to PO
        supplier_id INT,
        order_date DATETIME,
        expected_delivery_date DATETIME,
        actual_delivery_date DATETIME,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_product_id (product_id),
        INDEX idx_variant_id (variant_id),
        INDEX idx_purchase_order (purchase_order_id),
        FOREIGN KEY (product_id) REFERENCES product (pdt_id) ON DELETE CASCADE,
        FOREIGN KEY (variant_id) REFERENCES product_variation (id) ON DELETE CASCADE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE stock_movement
DROP FOREIGN KEY fk_stock_movement_receipt, -- if it exists
DROP COLUMN receipt_id,
ADD COLUMN stock_event_id INT NOT NULL AFTER id,
ADD INDEX idx_stock_event (stock_event_id),
ADD CONSTRAINT fk_stock_movement_event FOREIGN KEY (stock_event_id) REFERENCES stock_event (id) ON DELETE RESTRICT;

-- ============================================
-- Stock Receipts (Header for Stock-In documents)
-- ============================================
DROP TABLE IF EXISTS stock_receipt;

CREATE TABLE
    stock_receipt (
        id INT PRIMARY KEY AUTO_INCREMENT,
        -- Link to parent event (1:1)
        stock_event_id INT NOT NULL,
        -- Receipt-specific: quality inspection
        quality_status ENUM ('passed', 'partial', 'failed', 'pending') NOT NULL DEFAULT 'pending',
        inspection_date DATE NULL,
        quality_notes TEXT NULL,
        attachment_path VARCHAR(500) NULL,
        -- Audit
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_stock_receipt_event (stock_event_id),
        INDEX idx_quality_status (quality_status),
        CONSTRAINT fk_stock_receipt_event FOREIGN KEY (stock_event_id) REFERENCES stock_event (id) ON DELETE RESTRICT
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================
-- Stock Events (parent of all stock-affecting documents)
-- ============================================
DROP TABLE IF EXISTS stock_event;

CREATE TABLE
    stock_event (
        id INT PRIMARY KEY AUTO_INCREMENT,
        -- What kind of event this is (drives which subtype table exists)
        event_type ENUM (
            'receipt',
            'transfer',
            'return',
            'write_off',
            'cycle_count',
            'adjustment',
            'reservation',
            'release',
            'sale'
        ) NOT NULL,
        -- External reference (PO number, RMA, order id, etc.)
        reference_type VARCHAR(50) NULL,
        reference_number VARCHAR(100) NULL,
        -- Where the primary effect happens
        warehouse_id INT NOT NULL,
        -- Who and when (the "document" level, not the movement level)
        performed_by BIGINT UNSIGNED NULL,
        occurred_at DATETIME NOT NULL, -- business time; may differ from created_at
        -- Universal free-form
        notes TEXT NULL,
        metadata JSON NULL,
        -- Lifecycle (draft → posted → cancelled)
        status ENUM ('draft', 'posted', 'cancelled') NOT NULL DEFAULT 'draft',
        -- Audit
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        -- Indexes
        INDEX idx_event_type (event_type),
        INDEX idx_reference (reference_type, reference_number),
        INDEX idx_warehouse (warehouse_id),
        INDEX idx_occurred_at (occurred_at),
        INDEX idx_status (status),
        -- FKs
        CONSTRAINT fk_stock_event_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE RESTRICT,
        CONSTRAINT fk_stock_event_user FOREIGN KEY (performed_by) REFERENCES user (user_id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO
    stock_event (
        id,
        stock_event_type,
        stock_reference_type,
        reference_number,
        occurred_at,
        warehouse_id,
        performed_by,
        notes,
        metadata,
        event_status,
        created_at,
        updated_at
    )
VALUES
    (
        1,
        'receipt',
        'purchase_order',
        'PO-2026-0001',
        '2026-08-30 23:31:43',
        6,
        158,
        'Initial stock receipt from supplier',
        NULL,
        'draft',
        '2026-08-30 23:31:43',
        '2026-09-15 22:46:13'
    ),
    (
        2,
        'adjustment',
        'manual',
        'ADJ-2026-0001',
        '2026-08-30 23:31:43',
        6,
        158,
        'Manual stock count adjustment',
        NULL,
        'posted',
        '2026-08-30 23:31:43',
        '2026-09-15 22:46:13'
    ),
    (
        3,
        'sale',
        'sales_order',
        'SO-2026-0001',
        '2026-08-30 23:31:43',
        6,
        NULL,
        'Customer order processed',
        NULL,
        'cancelled',
        '2026-08-30 23:31:43',
        '2026-09-15 22:46:13'
    ),
    (
        4,
        'transfer',
        'transfer_order',
        'TR-2026-0001',
        '2026-08-30 23:31:43',
        6,
        158,
        'Transfer Paris → Lyon',
        NULL,
        'cancelled',
        '2026-08-30 23:31:43',
        '2026-09-15 22:46:13'
    );

-- =====================================================================
-- 4. stock_receipt  (1 row, linked to the receipt event)
-- =====================================================================
INSERT INTO
    stock_receipt (
        id,
        stock_event_id,
        quality_status,
        inspection_date,
        quality_notes,
        attachment_path,
        created_at,
        updated_at
    )
VALUES
    (
        1,
        1,
        'passed',
        '2026-08-31 09:00:00',
        'All items inspected, no defects found.',
        '/uploads/receipts/PO-2026-0001.pdf',
        '2026-08-30 23:31:43',
        '2026-09-15 22:46:13'
    );

-- ============================================
-- Warehouses
-- ============================================
INSERT INTO
    warehouse (
        name,
        code,
        address_line1,
        address_line2,
        city,
        state,
        postal_code,
        country_id,
        phone,
        email,
        managed_by,
        is_active,
        is_primary
    )
VALUES
    (
        'Main Warehouse - Paris',
        'WH-PAR-01',
        '123 Rue de Rivoli',
        NULL,
        'Paris',
        'Île-de-France',
        '75001',
        1, -- France
        '+33 1 23 45 67 89',
        'warehouse.paris@example.com',
        158, -- Admin user
        1,
        1
    ),
    (
        'Secondary Warehouse - Lyon',
        'WH-LYO-01',
        '456 Avenue des Lumières',
        'Bâtiment B',
        'Lyon',
        'Auvergne-Rhône-Alpes',
        '69001',
        1, -- France
        '+33 4 56 78 90 12',
        'warehouse.lyon@example.com',
        159, -- User ID 2
        1,
        0
    ),
    (
        'Berlin Distribution Center',
        'WH-BER-01',
        '789 Alexanderplatz',
        'Haus 3',
        'Berlin',
        'Berlin',
        '10178',
        2, -- Germany
        '+49 30 1234 5678',
        'warehouse.berlin@example.com',
        159, -- User ID 2
        1,
        0
    ),
    (
        'London Fulfillment Center',
        'WH-LON-01',
        '456 Oxford Street',
        'Unit 5',
        'London',
        'Greater London',
        'W1D 1AN',
        4, -- United Kingdom
        '+44 20 1234 5678',
        'warehouse.london@example.com',
        161, -- User ID 3
        1,
        0
    ),
    (
        'US East Coast Warehouse',
        'WH-NYC-01',
        '123 Broadway',
        'Suite 200',
        'New York',
        'NY',
        '10001',
        3, -- United States
        '+1 212 555 0100',
        'warehouse.nyc@example.com',
        161, -- User ID 3
        1,
        0
    );

-- ============================================
-- Stock Levels - Using real product IDs from your data
-- ============================================
-- Product 40: "Product with main image" (pdt_id: 40)
-- Has variant 59
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        40,
        NULL,
        6,
        50,
        0,
        50,
        5,
        10,
        20,
        'A-12-01',
        'in_stock',
        0,
        158
    ),
    (
        40,
        NULL,
        7,
        25,
        0,
        25,
        5,
        10,
        15,
        'B-03-05',
        'in_stock',
        0,
        158
    ),
    (
        40,
        59,
        6,
        15,
        0,
        15,
        3,
        8,
        10,
        'A-12-02',
        'in_stock',
        1,
        158
    );

-- Product 42: "Apple iPhone 14 Pro Max" (pdt_id: 42)
-- Has variant 79
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        42,
        NULL,
        6,
        150,
        0,
        150,
        20,
        50,
        100,
        'B-05-01',
        'in_stock',
        0,
        158
    ),
    (
        42,
        NULL,
        8,
        75,
        0,
        75,
        15,
        30,
        60,
        'C-01-05',
        'in_stock',
        0,
        158
    ),
    (
        42,
        79,
        6,
        30,
        0,
        30,
        5,
        10,
        20,
        'B-05-02',
        'in_stock',
        0,
        158
    );

-- Product 49: "PriceTest4" (pdt_id: 49)
-- Has variant 80
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        49,
        NULL,
        6,
        8,
        0,
        8,
        10,
        15,
        30,
        'C-08-03',
        'low_stock',
        0,
        158
    ),
    (
        49,
        80,
        6,
        5,
        0,
        5,
        5,
        8,
        15,
        'C-08-04',
        'low_stock',
        0,
        158
    );

-- Product 53: "PriceTest4" (pdt_id: 53)
-- Has variant 81
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        53,
        NULL,
        6,
        3,
        0,
        3,
        10,
        15,
        30,
        'D-02-01',
        'low_stock',
        1,
        158
    ),
    (
        53,
        81,
        6,
        2,
        0,
        2,
        5,
        8,
        15,
        'D-02-02',
        'out_of_stock',
        1,
        158
    );

-- Product 72: "TestVariationData" (pdt_id: 72)
-- No variants
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        72,
        NULL,
        6,
        145,
        0,
        145,
        20,
        40,
        80,
        'E-10-01',
        'in_stock',
        0,
        158
    ),
    (
        72,
        NULL,
        7,
        60,
        0,
        60,
        15,
        25,
        50,
        'F-01-03',
        'in_stock',
        0,
        158
    ),
    (
        72,
        NULL,
        9,
        30,
        0,
        30,
        10,
        20,
        40,
        'G-05-02',
        'in_stock',
        0,
        158
    );

-- Product 80: "TestVariationData" (pdt_id: 80)
-- No variants
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        80,
        NULL,
        6,
        145,
        0,
        145,
        20,
        40,
        80,
        'H-03-01',
        'in_stock',
        0,
        158
    ),
    (
        80,
        NULL,
        8,
        50,
        0,
        50,
        10,
        20,
        40,
        'I-02-04',
        'in_stock',
        0,
        158
    );

-- Product 81: "TestVariationData" (pdt_id: 81)
-- No variants
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        81,
        NULL,
        6,
        145,
        0,
        145,
        20,
        40,
        80,
        'J-07-01',
        'in_stock',
        0,
        158
    );

-- Product 112: "product test 2" (pdt_id: 112)
-- Has variant 62
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        112,
        NULL,
        6,
        12,
        0,
        12,
        5,
        8,
        15,
        'K-01-01',
        'in_stock',
        0,
        158
    ),
    (
        112,
        62,
        6,
        5,
        0,
        5,
        3,
        5,
        10,
        'K-01-02',
        'in_stock',
        0,
        158
    );

-- Product 1: "monet&eacute;l&eacute;" (pdt_id: 1)
-- Has variant 1
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        1,
        NULL,
        6,
        1414,
        0,
        1414,
        50,
        100,
        200,
        'L-01-01',
        'in_stock',
        0,
        158
    ),
    (
        1,
        1,
        6,
        25,
        0,
        25,
        5,
        10,
        20,
        'L-01-02',
        'in_stock',
        1,
        158
    );

-- Out of stock product example (pdt_id: 60)
INSERT INTO
    stock_level (
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        reserved_quantity,
        available_quantity,
        low_stock_threshold,
        reorder_point,
        reorder_quantity,
        shelf_location,
        stock_level_status,
        is_backorder_allowed,
        last_updated_by
    )
VALUES
    (
        60,
        NULL,
        6,
        0,
        0,
        0,
        5,
        10,
        20,
        'M-01-01',
        'out_of_stock',
        0,
        158
    );

-- ============================================
-- Stock Movements - Sample history
-- ============================================
INSERT INTO
    stock_movement (
        product_id,
        variant_id,
        movement_type,
        quantity,
        previous_quantity,
        new_quantity,
        reference_id,
        reference_type,
        reason,
        warehouse_id,
        performed_by
    )
VALUES
    -- Initial stock setup for Product 40
    (
        40,
        NULL,
        'purchase',
        50,
        0,
        50,
        'PO-001',
        'purchase_order',
        'Initial stock purchase',
        6,
        158
    ),
    (
        40,
        NULL,
        'purchase',
        25,
        50,
        75,
        'PO-002',
        'purchase_order',
        'Additional stock',
        7,
        158
    ),
    -- Stock adjustment for Product 49 (Low stock warning)
    (
        49,
        NULL,
        'adjustment',
        5,
        8,
        13,
        NULL,
        NULL,
        'Manual stock count adjustment',
        6,
        158
    ),
    -- Sale for Product 53 (Out of stock now)
    (
        53,
        NULL,
        'sale',
        -5,
        8,
        3,
        'ORD-20260827-00001',
        'order',
        'Customer order processed',
        6,
        NULL
    ),
    -- Reservation for Product 42
    (
        42,
        NULL,
        'reservation',
        -2,
        150,
        148,
        'ORD-20260827-00002',
        'order',
        'Reserved for pending order',
        6,
        NULL
    ),
    -- Transfer between warehouses
    (
        72,
        NULL,
        'transfer',
        -20,
        145,
        125,
        'TR-001',
        'transfer',
        'Moved to Lyon warehouse',
        6,
        158
    ),
    (
        72,
        NULL,
        'transfer',
        20,
        40,
        60,
        'TR-001',
        'transfer',
        'Received from Paris warehouse',
        7,
        158
    ),
    -- Write off damaged items
    (
        80,
        NULL,
        'write_off',
        -2,
        145,
        143,
        NULL,
        NULL,
        'Items damaged in warehouse',
        6,
        158
    ),
    -- Release reservation
    (
        42,
        NULL,
        'release',
        2,
        150,
        152,
        'ORD-20260827-00002',
        'order',
        'Order cancelled - releasing reservation',
        6,
        NULL
    ),
    -- Return from customer
    (
        40,
        59,
        'return',
        1,
        14,
        15,
        'RMA-001',
        'return',
        'Customer return - defective',
        6,
        158
    );

-- ============================================
-- Inventory Reservations - Pending orders
-- ============================================
INSERT INTO
    inventory_reservation (
        id,
        order_id,
        product_id,
        variant_id,
        warehouse_id,
        quantity,
        mouvement_status,
        reason,
        metadata,
        expires_at,
        confirmed_at,
        released_at
    )
VALUES
    (
        UUID (),
        8,
        42,
        NULL,
        6,
        2,
        'pending',
        'Order placed - awaiting payment',
        '{"order_total": 21359.99, "customer": "Sarah Johnson"}',
        DATE_ADD (NOW (), INTERVAL 2 HOUR),
        NULL,
        NULL
    ),
    (
        UUID (),
        8,
        40,
        NULL,
        6,
        1,
        'pending',
        'Order placed - awaiting payment',
        '{"order_total": 21359.99, "customer": "Sarah Johnson"}',
        DATE_ADD (NOW (), INTERVAL 2 HOUR),
        NULL,
        NULL
    ),
    (
        UUID (),
        9,
        49,
        80,
        6,
        3,
        'pending',
        'Order placed - awaiting payment',
        '{"order_total": 18299.99, "customer": "Michael Brown"}',
        DATE_ADD (NOW (), INTERVAL 2 HOUR),
        NULL,
        NULL
    ),
    (
        UUID (),
        10,
        53,
        NULL,
        6,
        2,
        'confirmed',
        'Payment confirmed - processing order',
        '{"order_total": 2926.66, "customer": "Sarah Johnson"}',
        DATE_ADD (NOW (), INTERVAL -1 HOUR),
        DATE_ADD (NOW (), INTERVAL -1 HOUR),
        NULL
    ),
    (
        UUID (),
        11,
        72,
        NULL,
        6,
        5,
        'expired',
        'Payment not completed within 2 hours',
        '{"order_total": 14593.32, "customer": "Sarah Johnson"}',
        DATE_ADD (NOW (), INTERVAL -3 HOUR),
        NULL,
        DATE_ADD (NOW (), INTERVAL -3 HOUR)
    ),
    (
        UUID (),
        12,
        1,
        1,
        6,
        2,
        'pending',
        'Order placed - awaiting payment',
        '{"order_total": 10358.32, "customer": "Emma Wilson"}',
        DATE_ADD (NOW (), INTERVAL 2 HOUR),
        NULL,
        NULL
    );

-- ============================================
-- Stock Reorder History
-- ============================================
INSERT INTO
    stock_reorder_history (
        product_id,
        variant_id,
        reorder_type,
        quantity_ordered,
        current_stock,
        reorder_point,
        purchase_order_id,
        supplier_id,
        order_date,
        expected_delivery_date
    )
VALUES
    -- Auto reorder for Product 49 (low stock)
    (
        49,
        NULL,
        'auto',
        30,
        8,
        15,
        1001,
        1,
        DATE_SUB (NOW (), INTERVAL 7 DAY),
        DATE_ADD (NOW (), INTERVAL 7 DAY)
    ),
    -- Auto reorder for Product 53
    (
        53,
        NULL,
        'auto',
        50,
        3,
        15,
        1002,
        1,
        DATE_SUB (NOW (), INTERVAL 5 DAY),
        DATE_ADD (NOW (), INTERVAL 10 DAY)
    ),
    -- Manual reorder for Product 40
    (
        40,
        NULL,
        'manual',
        100,
        50,
        10,
        1003,
        2,
        DATE_SUB (NOW (), INTERVAL 3 DAY),
        DATE_ADD (NOW (), INTERVAL 14 DAY)
    ),
    -- Auto reorder for Product 72
    (
        72,
        NULL,
        'auto',
        80,
        145,
        40,
        1004,
        1,
        DATE_SUB (NOW (), INTERVAL 10 DAY),
        DATE_SUB (NOW (), INTERVAL -5 DAY)
    ),
    -- Reorder for variant
    (
        1,
        1,
        'manual',
        20,
        25,
        5,
        1005,
        3,
        DATE_SUB (NOW (), INTERVAL 2 DAY),
        DATE_ADD (NOW (), INTERVAL 7 DAY)
    );

-- ============================================
-- Quick Stock Status Summary
-- ============================================
SELECT
    p.pdt_id AS product_id,
    p.name AS product_name,
    p.sku AS product_sku,
    w.name AS warehouse_name,
    sl.quantity AS current_stock,
    sl.reserved_quantity AS reserved,
    sl.available_quantity AS available,
    sl.low_stock_threshold AS threshold,
    sl.stock_level_status AS status,
    CASE
        WHEN sl.available_quantity <= 0 THEN '⚠️ OUT OF STOCK'
        WHEN sl.available_quantity <= sl.low_stock_threshold THEN '⚠️ LOW STOCK'
        ELSE '✅ IN STOCK'
    END AS stock_alert
FROM
    stock_level sl
    JOIN product p ON sl.product_id = p.pdt_id
    JOIN warehouse w ON sl.warehouse_id = w.id
WHERE
    sl.available_quantity > 0
    OR sl.stock_level_status != 'in_stock'
ORDER BY
    CASE
        WHEN sl.available_quantity <= 0 THEN 1
        WHEN sl.available_quantity <= sl.low_stock_threshold THEN 2
        ELSE 3
    END,
    sl.available_quantity ASC;