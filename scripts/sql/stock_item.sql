DROP TABLE IF EXISTS `stock_item`;

CREATE TABLE
    stock_item (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        -- Identity
        product_id BIGINT UNSIGNED NOT NULL,
        variant_id BIGINT UNSIGNED NULL,
        warehouse_id INT (11) NOT NULL,
        item_condition ENUM ('New', 'Refurbished', 'Used', 'Damaged') NOT NULL DEFAULT 'New',
        -- Tracking mode: 'lot' = batch-level, 'serial' = per-unit
        tracking_mode ENUM ('lot', 'serial') NOT NULL DEFAULT 'lot',
        lot_number VARCHAR(100) NULL,
        serial_number VARCHAR(100) NULL,
        supplier_lot_ref VARCHAR(100) NULL, -- supplier's own lot code
        -- Current lifecycle state
        lifecycle_status ENUM (
            'received',
            'quarantined',
            'available',
            'rejected',
            'depleted'
        ) NOT NULL DEFAULT 'received',
        quantity INT (11) NOT NULL, -- units in this lot (1 for serial)
        -- Provenance: which movement created this item
        source_movement_id BIGINT UNSIGNED NOT NULL,
        source_event_id INT (11) NOT NULL,
        received_at DATETIME NOT NULL,
        unit_cost DECIMAL(15, 4) NULL,
        -- Depletion
        depleted_at DATETIME NULL,
        depleted_movement_id BIGINT UNSIGNED NULL,
        depleted_reason VARCHAR(100) NULL, -- 'sale','write_off','transfer','disposal','return_to_supplier'
        -- Timestamps
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_si_product FOREIGN KEY (product_id) REFERENCES product (pdt_id),
        CONSTRAINT fk_si_variant FOREIGN KEY (variant_id) REFERENCES product_variation (id),
        CONSTRAINT fk_si_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouse (id),
        CONSTRAINT fk_si_movement FOREIGN KEY (source_movement_id) REFERENCES stock_movement (id),
        UNIQUE KEY uq_si_serial (serial_number),
        UNIQUE KEY uq_si_lot (product_id, variant_id, warehouse_id, lot_number),
        -- THE query index: available stock by product/warehouse
        INDEX idx_si_available (
            product_id,
            variant_id,
            warehouse_id,
            lifecycle_status,
            received_at
        ),
        INDEX idx_si_lifecycle (lifecycle_status),
        INDEX idx_si_supplier_lot (supplier_lot_ref)
    );