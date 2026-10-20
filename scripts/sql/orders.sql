DROP TABLE IF EXISTS orders;

CREATE TABLE
    orders (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id BIGINT UNSIGNED,
        order_number VARCHAR(50) NOT NULL UNIQUE,
        status ENUM (
            'draft',
            'pending',
            'paid',
            'failed',
            'refunded',
            'disputed',
            'cancelled'
        ) NOT NULL DEFAULT 'draft',
        -- Financials
        subtotal DECIMAL(12, 2) NOT NULL,
        tax_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
        shipping_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
        discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(12, 2) NOT NULL,
        currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
        -- Customer Info (denormalized for order snapshot)
        customer_email VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(50),
        customer_first_name VARCHAR(100),
        customer_last_name VARCHAR(100),
        -- Addresses (foreign keys to address book)
        shipping_address_id INT UNSIGNED,
        billing_address_id INT UNSIGNED,
        -- Shipping
        shipping_method_code VARCHAR(50),
        shipping_carrier VARCHAR(100),
        tracking_number VARCHAR(100),
        shipped_at DATETIME,
        -- Payment
        payment_method ENUM ('card', 'paypal', 'applepay', 'googlepay') NOT NULL,
        payment_intent_id VARCHAR(255),
        payment_method_id VARCHAR(255), -- Stripe PaymentMethod ID
        payment_status VARCHAR(50) DEFAULT 'pending',
        paid_at DATETIME,
        failed_at DATETIME,
        -- Gift options
        is_gift BOOLEAN DEFAULT FALSE,
        gift_message TEXT,
        -- Audit & Metadata
        ip_address VARCHAR(45),
        user_agent TEXT,
        checkout_session_id VARCHAR(255),
        notes TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL COMMENT 'Soft delete timestamp for archival purposes',
        -- Draft-per-session guard: non-NULL only for active DRAFT orders so a
        -- unique key allows one live draft per checkout session while leaving
        -- completed/archived orders free to be repaid in the same session.
        draft_session_key VARCHAR(255) GENERATED ALWAYS AS (
            IF (
                status = 'draft'
                AND deleted_at IS NULL,
                checkout_session_id,
                NULL
            )
        ) STORED,
        -- Indexes
        INDEX idx_user_id (user_id),
        INDEX idx_order_number (order_number),
        INDEX idx_status (status),
        INDEX idx_payment_intent (payment_intent_id),
        INDEX idx_created_at (created_at),
        INDEX idx_customer_email (customer_email),
        UNIQUE KEY uq_orders_active_draft_session (draft_session_key),
        FOREIGN KEY (user_id) REFERENCES user (user_id) ON DELETE RESTRICT,
        FOREIGN KEY (shipping_address_id) REFERENCES address (id) ON DELETE SET NULL,
        FOREIGN KEY (billing_address_id) REFERENCES address (id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Prevent multiple DRAFT orders per user (optional)
-- Note: This depends on your business logic
ALTER TABLE orders MODIFY shipping_address_id INT UNSIGNED NULL,
MODIFY billing_address_id INT UNSIGNED NULL,
MODIFY shipping_method_code VARCHAR(50) NULL,
MODIFY shipping_carrier VARCHAR(100) NULL,
MODIFY tracking_number VARCHAR(100) NULL,
MODIFY shipped_at DATETIME NULL,
MODIFY payment_intent_id VARCHAR(255) NULL,
MODIFY payment_method_id VARCHAR(255) NULL,
MODIFY paid_at DATETIME NULL,
MODIFY failed_at DATETIME NULL,
MODIFY ip_address VARCHAR(45) NULL,
MODIFY user_agent TEXT NULL,
MODIFY checkout_session_id VARCHAR(255) NULL,
MODIFY notes TEXT NULL,
MODIFY customer_phone VARCHAR(50) NULL,
MODIFY customer_first_name VARCHAR(100) NULL,
MODIFY customer_last_name VARCHAR(100) NULL;

DESCRIBE orders;

-- ─────────────────────────────────────────────────────────────
-- MIGRATION (existing databases only — fresh installs already
-- get the draft_session_key column from CREATE TABLE above):
--
-- Guarantee at most one active DRAFT order per checkout session.
-- Non-DRAFT or soft-deleted rows collapse to NULL, so completing or
-- archiving a draft frees the slot for the next purchase in the same
-- browser session.
-- ─────────────────────────────────────────────────────────────
-- ALTER TABLE orders
--     ADD COLUMN draft_session_key VARCHAR(255)
--         GENERATED ALWAYS AS (IF(status = 'draft' AND deleted_at IS NULL, checkout_session_id, NULL)) STORED,
--     ADD UNIQUE KEY uq_orders_active_draft_session (draft_session_key);
DROP TABLE IF EXISTS order_item;

CREATE TABLE
    order_item (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        -- Product reference
        product_id BIGINT UNSIGNED,
        variant_id INT,
        product_sku VARCHAR(100) NOT NULL,
        -- Denormalized product snapshot
        product_name VARCHAR(255) NOT NULL,
        product_description TEXT,
        product_image_url VARCHAR(500),
        -- Pricing
        unit_price DECIMAL(12, 2) NOT NULL,
        quantity INT NOT NULL,
        total_price DECIMAL(12, 2) NOT NULL,
        tax_rate DECIMAL(5, 2) DEFAULT 0.00,
        tax_amount DECIMAL(12, 2) DEFAULT 0.00,
        discount_amount DECIMAL(12, 2) DEFAULT 0.00,
        -- Options/Attributes (JSON)
        attributes JSON, -- e.g., {"size": "M", "color": "Blue"}
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_order_id (order_id),
        INDEX idx_product_id (product_id),
        INDEX idx_sku (product_sku),
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES product (pdt_id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE order_item MODIFY variant_id INT NULL,
MODIFY product_description TEXT NULL,
MODIFY product_image_url VARCHAR(500) NULL,
MODIFY attributes JSON NULL,
ADD INDEX idx_variant_id (variant_id);

-- Instead of warehouse_id on orders table
ALTER TABLE order_item
ADD COLUMN assigned_warehouse_id INT NULL,
ADD COLUMN picked_by INT NULL,
ADD COLUMN picked_at DATETIME NULL,
ADD COLUMN fulfilled_from_warehouse_id INT NULL,
ADD FOREIGN KEY (assigned_warehouse_id) REFERENCES warehouse (id);

DROP TABLE IF EXISTS payment_attempt;

CREATE TABLE
    payment_attempt (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        -- Stripe references
        payment_intent_id VARCHAR(255) NOT NULL,
        payment_method_id VARCHAR(255) NULL,
        client_secret VARCHAR(255) NULL,
        -- Payment details
        amount DECIMAL(12, 2) NOT NULL,
        currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
        status ENUM ('created', 'confirmed', 'failed', 'canceled') NOT NULL DEFAULT 'created',
        -- Error handling
        error_code VARCHAR(50) NULL,
        error_message TEXT NULL,
        error_type VARCHAR(50) NULL,
        -- Response data
        stripe_response JSON NULL, -- Full Stripe response for debugging
        -- Timestamps
        completed_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        -- Indexes
        INDEX idx_order_id (order_id),
        INDEX idx_payment_intent (payment_intent_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at),
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

DROP TABLE IF EXISTS order_status_history;

-- Current schema (needs updates)
CREATE TABLE
    order_status_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        status_from VARCHAR(50), -- Should reference OrderStatus enum
        status_to VARCHAR(50) NOT NULL, -- Should reference OrderStatus enum
        reason TEXT NULL, -- ✅ Already nullable (good)
        changed_by_user_id BIGINT UNSIGNED NULL, -- ✅ Already nullable (good)
        changed_by_system BOOLEAN DEFAULT FALSE,
        metadata JSON NULL, -- ✅ Already nullable (good)
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
        FOREIGN KEY (changed_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
        INDEX idx_order_id (order_id),
        INDEX idx_status_to (status_to),
        INDEX idx_created_at (created_at)
    );

DROP TABLE IF EXISTS stripe_webhook_event;

CREATE TABLE
    stripe_webhook_event (
        id INT PRIMARY KEY AUTO_INCREMENT,
        event_id VARCHAR(255) NOT NULL UNIQUE, -- Stripe's idempotency key
        event_type VARCHAR(100) NOT NULL,
        object_type VARCHAR(50) NOT NULL, -- payment_intent, charge, etc.
        object_id VARCHAR(255) NOT NULL,
        -- Relation to our system
        order_id INT,
        -- Event data
        payload JSON NOT NULL,
        processed BOOLEAN DEFAULT FALSE,
        processed_at DATETIME,
        processing_error TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_event_id (event_id),
        INDEX idx_event_type (event_type),
        INDEX idx_object_id (object_id),
        INDEX idx_order_id (order_id),
        INDEX idx_processed (processed),
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

DROP TABLE IF EXISTS checkout_session;

CREATE TABLE
    checkout_session (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id VARCHAR(255) NOT NULL UNIQUE,
        user_id BIGINT UNSIGNED,
        order_id INT,
        -- Checkout progress
        current_step INT DEFAULT 1,
        completed BOOLEAN DEFAULT FALSE,
        abandoned BOOLEAN DEFAULT FALSE,
        abandoned_at DATETIME,
        -- Session data (serialized CheckoutState)
        session_data JSON,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_session_id (session_id),
        INDEX idx_user_id (user_id),
        INDEX idx_order_id (order_id),
        INDEX idx_abandoned (abandoned),
        FOREIGN KEY (user_id) REFERENCES user (user_id) ON DELETE SET NULL,
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Insert test orders
INSERT INTO
    orders (
        user_id,
        order_number,
        status,
        subtotal,
        tax_amount,
        shipping_amount,
        discount_amount,
        total_amount,
        currency,
        customer_email,
        customer_phone,
        customer_first_name,
        customer_last_name,
        shipping_address_id,
        billing_address_id,
        shipping_method_code,
        shipping_carrier,
        payment_method,
        payment_intent_id,
        payment_status,
        is_gift,
        ip_address,
        created_at,
        updated_at
    )
VALUES
    (
        158,
        'ORD-2026-00001',
        'paid',
        18300.00,
        3050.00,
        9.99,
        0.00,
        21359.99,
        'EUR',
        'sarah.johnson@email.com',
        '+1-555-123-4567',
        'Sarah',
        'Johnson',
        1,
        2,
        'standard',
        'Royal Mail',
        'card',
        'pi_3P5xQq2eZvKYlo2C1abc123',
        'succeeded',
        FALSE,
        '192.168.1.100',
        '2026-01-15 10:30:00',
        '2026-01-15 10:35:00'
    ),
    (
        158,
        'ORD-2026-00002',
        'pending',
        4500.00,
        750.00,
        24.99,
        0.00,
        5274.99,
        'EUR',
        'sarah.johnson@email.com',
        '+1-555-123-4567',
        'Sarah',
        'Johnson',
        3,
        3,
        'express',
        'DHL',
        'card',
        'pi_3P5xQs2eZvKYlo2C2def456',
        'requires_confirmation',
        TRUE,
        '192.168.1.101',
        '2026-01-16 14:20:00',
        '2026-01-16 14:25:00'
    ),
    (
        159,
        'ORD-2026-00003',
        'draft',
        12500.00,
        2083.33,
        9.99,
        0.00,
        14593.32,
        'EUR',
        'michael.brown@email.com',
        '+1-555-987-6543',
        'Michael',
        'Brown',
        4,
        4,
        'standard',
        'Royal Mail',
        'card',
        'pi_3P5xQv2eZvKYlo2C3ghi789',
        'requires_payment_method',
        FALSE,
        '192.168.1.102',
        '2026-01-16 16:00:00',
        '2026-01-16 16:05:00'
    ),
    (
        158,
        'ORD-2026-00004',
        'failed',
        2500.00,
        416.67,
        9.99,
        0.00,
        2926.66,
        'EUR',
        'sarah.johnson@email.com',
        '+1-555-123-4567',
        'Sarah',
        'Johnson',
        1,
        1,
        'standard',
        'Royal Mail',
        'card',
        'pi_3P5xQy2eZvKYlo2C4jkl012',
        'failed',
        FALSE,
        '192.168.1.103',
        '2026-01-17 09:15:00',
        '2026-01-17 09:20:00'
    ),
    (
        161,
        'ORD-2026-00005',
        'refunded',
        8900.00,
        1483.33,
        24.99,
        50.00,
        10358.32,
        'EUR',
        'emma.wilson@email.com',
        '+1-555-456-7890',
        'Emma',
        'Wilson',
        5,
        5,
        'express',
        'FedEx',
        'paypal',
        'pi_3P5xR12eZvKYlo2C5mno345',
        'succeeded',
        FALSE,
        '192.168.1.104',
        '2026-01-18 11:45:00',
        '2026-01-18 11:50:00'
    ),
    (
        159,
        'ORD-2026-00006',
        'disputed',
        15750.00,
        2625.00,
        24.99,
        0.00,
        18399.99,
        'EUR',
        'michael.brown@email.com',
        '+1-555-987-6543',
        'Michael',
        'Brown',
        6,
        6,
        'express',
        'DHL',
        'card',
        'pi_3P5xR42eZvKYlo2C6pqr678',
        'succeeded',
        FALSE,
        '192.168.1.105',
        '2026-01-19 13:30:00',
        '2026-01-19 13:35:00'
    ),
    (
        158,
        'ORD-2026-00007',
        'cancelled',
        3000.00,
        500.00,
        9.99,
        0.00,
        3509.99,
        'EUR',
        'sarah.johnson@email.com',
        '+1-555-123-4567',
        'Sarah',
        'Johnson',
        2,
        2,
        'standard',
        'Royal Mail',
        'card',
        'pi_3P5xR72eZvKYlo2C7stu901',
        'canceled',
        FALSE,
        '192.168.1.106',
        '2026-01-20 15:00:00',
        '2026-01-20 15:05:00'
    );

INSERT INTO
    order_item (
        order_id,
        product_id,
        variant_id,
        product_sku,
        product_name,
        product_description,
        product_image_url,
        unit_price,
        quantity,
        total_price,
        tax_rate,
        tax_amount,
        discount_amount,
        attributes,
        created_at,
        updated_at
    )
VALUES
    -- Order 1 items
    (
        8,
        1,
        1001,
        'LAP-001-BLK',
        'Premium Laptop X1',
        'High-performance laptop with 16GB RAM, 512GB SSD',
        '/images/products/laptop-x1.jpg',
        1299.99,
        1,
        1299.99,
        20.00,
        216.67,
        0.00,
        '{"color":"Black","ram":"16GB","storage":"512GB"}',
        '2026-01-15 10:30:00',
        '2026-01-15 10:30:00'
    ),
    (
        8,
        36,
        1005,
        'MON-001-27',
        'Ultra HD Monitor 27"',
        '4K UHD monitor with HDR support',
        '/images/products/monitor-27.jpg',
        450.00,
        2,
        900.00,
        20.00,
        150.00,
        0.00,
        '{"size":"27 inch","resolution":"4K","refresh":"60Hz"}',
        '2026-01-15 10:30:00',
        '2026-01-15 10:30:00'
    ),
    (
        8,
        40,
        1008,
        'KEY-001-MEC',
        'Mechanical Keyboard RGB',
        'Wireless mechanical keyboard with RGB backlight',
        '/images/products/keyboard-mec.jpg',
        89.99,
        3,
        269.97,
        20.00,
        45.00,
        0.00,
        '{"layout":"US","switch_type":"Red","color":"White"}',
        '2026-01-15 10:30:00',
        '2026-01-15 10:30:00'
    ),
    -- Order 2 items
    (
        9,
        42,
        2003,
        'PHO-001-128',
        'SmartPhone X Pro',
        'Latest model with 128GB storage',
        '/images/products/phone-pro.jpg',
        999.99,
        2,
        1999.98,
        20.00,
        333.33,
        0.00,
        '{"color":"Silver","storage":"128GB"}',
        '2026-01-16 14:20:00',
        '2026-01-16 14:20:00'
    ),
    -- Order 3 items
    (
        10,
        44,
        3001,
        'TAB-001-256',
        'Tablet Pro 12.9"',
        'Premium tablet with M2 chip',
        '/images/products/tablet-pro.jpg',
        1099.99,
        1,
        1099.99,
        20.00,
        183.33,
        0.00,
        '{"color":"Space Gray","storage":"256GB"}',
        '2026-01-16 16:00:00',
        '2026-01-16 16:00:00'
    ),
    -- Order 4 items
    (
        11,
        45,
        4002,
        'ACC-001-CHG',
        'Wireless Charger',
        'Fast wireless charging pad',
        '/images/products/charger.jpg',
        39.99,
        3,
        119.97,
        20.00,
        20.00,
        0.00,
        '{"color":"White","power":"15W"}',
        '2026-01-17 09:15:00',
        '2026-01-17 09:15:00'
    ),
    -- Order 5 items
    (
        12,
        46,
        5005,
        'AUD-001-HEA',
        'Premium Headphones',
        'Noise-cancelling over-ear headphones',
        '/images/products/headphones.jpg',
        299.99,
        2,
        599.98,
        20.00,
        100.00,
        50.00,
        '{"color":"Black","type":"Wireless"}',
        '2026-01-18 11:45:00',
        '2026-01-18 11:45:00'
    ),
    -- Order 6 items
    (
        13,
        49,
        6003,
        'GAM-001-CON',
        'Gaming Console',
        'Next-gen gaming console',
        '/images/products/console.jpg',
        499.99,
        1,
        499.99,
        20.00,
        83.33,
        0.00,
        '{"storage":"1TB","bundle":"Yes"}',
        '2026-01-19 13:30:00',
        '2026-01-19 13:30:00'
    ),
    -- Order 7 items
    (
        14,
        53,
        7001,
        'BAG-001-LAP',
        'Laptop Backpack',
        'Waterproof laptop backpack',
        '/images/products/backpack.jpg',
        59.99,
        2,
        119.98,
        20.00,
        20.00,
        0.00,
        '{"color":"Black","size":"15 inch"}',
        '2026-01-20 15:00:00',
        '2026-01-20 15:00:00'
    );

INSERT INTO
    payment_attempt (
        order_id,
        payment_intent_id,
        payment_method_id,
        client_secret,
        amount,
        currency,
        status,
        error_code,
        error_message,
        error_type,
        stripe_response,
        created_at,
        completed_at
    )
VALUES
    (
        8,
        'pi_3P5xQq2eZvKYlo2C1abc123',
        'pm_1P5xQq2eZvKYlo2C1def456',
        'pi_3P5xQq2eZvKYlo2C1abc123_secret_xyz',
        21359.99,
        'EUR',
        'confirmed',
        NULL,
        NULL,
        NULL,
        '{"id":"pi_3P5xQq2eZvKYlo2C1abc123","status":"succeeded","amount":21359.99,"currency":"eur"}',
        '2026-01-15 10:32:00',
        '2026-01-15 10:33:00'
    ),
    (
        9,
        'pi_3P5xQs2eZvKYlo2C2def456',
        'pm_1P5xQs2eZvKYlo2C2ghi789',
        'pi_3P5xQs2eZvKYlo2C2def456_secret_abc',
        5274.99,
        'EUR',
        'created',
        NULL,
        NULL,
        NULL,
        '{"id":"pi_3P5xQs2eZvKYlo2C2def456","status":"requires_confirmation","amount":5274.99,"currency":"eur"}',
        '2026-01-16 14:22:00',
        NULL
    ),
    (
        11,
        'pi_3P5xQy2eZvKYlo2C4jkl012',
        'pm_1P5xQy2eZvKYlo2C4mno345',
        'pi_3P5xQy2eZvKYlo2C4jkl012_secret_ghi',
        2926.66,
        'EUR',
        'failed',
        'card_declined',
        'Your card was declined.',
        'card_error',
        '{"id":"pi_3P5xQy2eZvKYlo2C4jkl012","status":"failed","amount":2926.66,"currency":"eur","error":{"type":"card_error","code":"card_declined"}}',
        '2026-01-17 09:17:00',
        '2026-01-17 09:18:00'
    ),
    (
        12,
        'pi_3P5xR12eZvKYlo2C5mno345',
        'pm_1P5xR12eZvKYlo2C5pqr678',
        'pi_3P5xR12eZvKYlo2C5mno345_secret_jkl',
        10358.32,
        'EUR',
        'confirmed',
        NULL,
        NULL,
        NULL,
        '{"id":"pi_3P5xR12eZvKYlo2C5mno345","status":"succeeded","amount":10358.32,"currency":"eur"}',
        '2026-01-18 11:47:00',
        '2026-01-18 11:48:00'
    );

INSERT INTO
    order_status_history (
        order_id,
        status_from,
        status_to,
        reason,
        changed_by_user_id,
        changed_by_system,
        metadata,
        created_at
    )
VALUES
    (
        8,
        'draft',
        'pending',
        'Checkout completed',
        158,
        TRUE,
        '{"checkout_session":"sess_abc123"}',
        '2026-01-15 10:35:00'
    ),
    (
        8,
        'pending',
        'paid',
        'Payment succeeded via Stripe',
        158,
        TRUE,
        '{"payment_intent":"pi_3P5xQq2eZvKYlo2C1abc123"}',
        '2026-01-15 10:36:00'
    ),
    (
        9,
        'draft',
        'pending',
        'Checkout completed',
        159,
        TRUE,
        '{"checkout_session":"sess_def456"}',
        '2026-01-16 14:25:00'
    ),
    (
        11,
        'draft',
        'pending',
        'Checkout completed',
        161,
        TRUE,
        '{"checkout_session":"sess_ghi789"}',
        '2026-01-17 09:20:00'
    ),
    (
        11,
        'pending',
        'failed',
        'Payment declined',
        163,
        TRUE,
        '{"payment_intent":"pi_3P5xQy2eZvKYlo2C4jkl012","error":"card_declined"}',
        '2026-01-17 09:21:00'
    ),
    (
        12,
        'draft',
        'pending',
        'Checkout completed',
        159,
        TRUE,
        '{"checkout_session":"sess_jkl012"}',
        '2026-01-18 11:50:00'
    ),
    (
        12,
        'pending',
        'paid',
        'Payment succeeded via Stripe',
        158,
        TRUE,
        '{"payment_intent":"pi_3P5xR12eZvKYlo2C5mno345"}',
        '2026-01-18 11:51:00'
    ),
    (
        12,
        'paid',
        'refunded',
        'Customer requested refund',
        158,
        FALSE,
        '{"refund_id":"re_1P5xR12eZvKYlo2C6pqr678"}',
        '2026-01-20 09:00:00'
    ),
    (
        13,
        'draft',
        'pending',
        'Checkout completed',
        NULL,
        TRUE,
        '{"checkout_session":"sess_mno345"}',
        '2026-01-19 13:35:00'
    ),
    (
        14,
        'pending',
        'paid',
        'Payment succeeded via Stripe',
        NULL,
        TRUE,
        '{"payment_intent":"pi_3P5xR42eZvKYlo2C6pqr678"}',
        '2026-01-19 13:36:00'
    ),
    (
        13,
        'paid',
        'disputed',
        'Customer filed dispute',
        NULL,
        TRUE,
        '{"dispute_id":"dp_1P5xR42eZvKYlo2C7stu901"}',
        '2026-01-21 14:00:00'
    ),
    (
        14,
        'draft',
        'cancelled',
        'Customer cancelled order',
        158,
        FALSE,
        NULL,
        '2026-01-20 15:10:00'
    );

INSERT INTO
    stripe_webhook_event (
        event_id,
        event_type,
        object_type,
        object_id,
        order_id,
        payload,
        processed,
        processed_at,
        created_at
    )
VALUES
    (
        'evt_1P5xQq2eZvKYlo2C1abc123',
        'payment_intent.succeeded',
        'payment_intent',
        'pi_3P5xQq2eZvKYlo2C1abc123',
        8,
        '{"id":"evt_1P5xQq2eZvKYlo2C1abc123","type":"payment_intent.succeeded","data":{"object":{"id":"pi_3P5xQq2eZvKYlo2C1abc123","status":"succeeded"}}}',
        TRUE,
        '2026-01-15 10:36:00',
        '2026-01-15 10:36:00'
    ),
    (
        'evt_1P5xQy2eZvKYlo2C4jkl012',
        'payment_intent.payment_failed',
        'payment_intent',
        'pi_3P5xQy2eZvKYlo2C4jkl012',
        11,
        '{"id":"evt_1P5xQy2eZvKYlo2C4jkl012","type":"payment_intent.payment_failed","data":{"object":{"id":"pi_3P5xQy2eZvKYlo2C4jkl012","status":"failed"}}}',
        TRUE,
        '2026-01-17 09:21:00',
        '2026-01-17 09:21:00'
    ),
    (
        'evt_1P5xR12eZvKYlo2C5mno345',
        'payment_intent.succeeded',
        'payment_intent',
        'pi_3P5xR12eZvKYlo2C5mno345',
        12,
        '{"id":"evt_1P5xR12eZvKYlo2C5mno345","type":"payment_intent.succeeded","data":{"object":{"id":"pi_3P5xR12eZvKYlo2C5mno345","status":"succeeded"}}}',
        TRUE,
        '2026-01-18 11:51:00',
        '2026-01-18 11:51:00'
    ),
    (
        'evt_1P5xR42eZvKYlo2C6pqr678',
        'payment_intent.succeeded',
        'payment_intent',
        'pi_3P5xR42eZvKYlo2C6pqr678',
        13,
        '{"id":"evt_1P5xR42eZvKYlo2C6pqr678","type":"payment_intent.succeeded","data":{"object":{"id":"pi_3P5xR42eZvKYlo2C6pqr678","status":"succeeded"}}}',
        TRUE,
        '2026-01-19 13:36:00',
        '2026-01-19 13:36:00'
    ),
    (
        'evt_1P5xR72eZvKYlo2C7stu901',
        'payment_intent.canceled',
        'payment_intent',
        'pi_3P5xR72eZvKYlo2C7stu901',
        14,
        '{"id":"evt_1P5xR72eZvKYlo2C7stu901","type":"payment_intent.canceled","data":{"object":{"id":"pi_3P5xR72eZvKYlo2C7stu901","status":"canceled"}}}',
        TRUE,
        '2026-01-20 15:05:00',
        '2026-01-20 15:05:00'
    );