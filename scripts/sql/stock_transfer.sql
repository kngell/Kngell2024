-- =====================================================================
-- Stock event schema update: shared attachments + stock transfer subtype
-- Target: MariaDB 10.2.7+
--
-- Convention change: subtype tables are named stock_xxx (not st_xxx).
-- Transfers are NOT stored in a dedicated line table: each line is a
-- pair of stock_movement rows (outbound at source, inbound at destination).
--
-- ASSUMPTION TO CONFIRM: stock_movement.quantity is a SIGNED delta
-- (negative = stock leaves stock_movement.warehouse_id).
-- =====================================================================
-- ---------------------------------------------------------------------
-- 0. Rename existing receipt subtype to the stock_xxx convention
-- ---------------------------------------------------------------------
RENAME TABLE st_receipt TO stock_receipt;

ALTER TABLE stock_receipt CHANGE st_receipt_id stock_receipt_id INT (11) NOT NULL AUTO_INCREMENT;

-- ---------------------------------------------------------------------
-- 1. Shared attachments (usable by every subtype)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS stock_event_attachment;

CREATE TABLE
    stock_event_attachment (
        id INT (11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        stock_event_id INT (11) NOT NULL,
        attachment_kind ENUM (
            'inspection_report',
            'packing_slip',
            'transport_document',
            'delivery_note',
            'damage_photo',
            'other'
        ) NOT NULL DEFAULT 'other',
        file_path VARCHAR(500) NOT NULL,
        original_name VARCHAR(255) NULL,
        mime_type VARCHAR(100) NULL,
        size_bytes INT UNSIGNED NULL,
        alt_text VARCHAR(255) NULL,
        uploaded_by BIGINT (20) UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT current_timestamp(),
        KEY idx_sea_event (stock_event_id, attachment_kind),
        CONSTRAINT fk_sea_event FOREIGN KEY (stock_event_id) REFERENCES stock_event (id) ON DELETE CASCADE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Move existing receipt attachments (assumes one path per row)
INSERT INTO
    stock_event_attachment (
        stock_event_id,
        attachment_kind,
        file_path,
        created_at
    )
SELECT
    stock_event_id,
    'inspection_report',
    attachment_path,
    created_at
FROM
    stock_receipt
WHERE
    attachment_path IS NOT NULL
    AND attachment_path <> '';

-- Run only after verifying the copy above (and taking a backup):
-- ALTER TABLE stock_receipt DROP COLUMN attachment_path;
-- ---------------------------------------------------------------------
-- 2. Link movements together (generic, not transfer specific)
--    Inbound leg -> outbound leg for transfers. Also usable for
--    reversals (cancel) and return-to-original-sale links later.
-- ---------------------------------------------------------------------
ALTER TABLE stock_movement
ADD COLUMN related_movement_id BIGINT (20) UNSIGNED NULL AFTER stock_event_id,
ADD KEY idx_sm_related (related_movement_id),
ADD CONSTRAINT fk_sm_related FOREIGN KEY (related_movement_id) REFERENCES stock_movement (id);

-- ---------------------------------------------------------------------
-- 3. Transfer subtype (header only)
--
--    Source warehouse stays in stock_event.warehouse_id.
--    stock_event.occurred_at = when goods left the source.
--
--    transfer_status:
--      pending     draft, nothing moved yet            (event_status = draft)
--      in_transit  shipped: outbound movements posted  (event_status = posted)
--      received    inbound movements posted, closed    (event_status = posted)
--      cancelled   abandoned; if it was in transit, post reversing
--                  movements back to the source
-- ---------------------------------------------------------------------
CREATE TABLE
    stock_transfer (
        st_transfer_id INT (11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        stock_event_id INT (11) NOT NULL,
        destination_warehouse_id INT (11) NOT NULL,
        transfer_status ENUM ('pending', 'in_transit', 'received', 'cancelled') NOT NULL DEFAULT 'pending',
        transfer_reason ENUM (
            'customer_return',
            'internal_transfer',
            'supplier_return',
            'damaged_goods',
            'inventory_adjustment',
            'rebalancing',
            'replenishment',
            'customer_demand',
            'other'
        ) NULL,
        carrier VARCHAR(100) NULL,
        tracking_number VARCHAR(100) NULL,
        shipped_at DATETIME NULL,
        expected_arrival_date DATE NULL,
        received_at DATETIME NULL,
        received_by BIGINT (20) UNSIGNED NULL,
        discrepancy_notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT current_timestamp(),
        updated_at DATETIME NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        UNIQUE KEY uq_stock_transfer_event (stock_event_id),
        KEY idx_stock_transfer_status (transfer_status),
        KEY idx_stock_transfer_dest (destination_warehouse_id, transfer_status),
        KEY idx_stock_transfer_tracking (tracking_number),
        CONSTRAINT fk_stock_transfer_event FOREIGN KEY (stock_event_id) REFERENCES stock_event (id),
        CONSTRAINT fk_stock_transfer_dest FOREIGN KEY (destination_warehouse_id) REFERENCES warehouse (id),
        CONSTRAINT chk_stock_transfer_received CHECK (
            transfer_status <> 'received'
            OR received_at IS NOT NULL
        )
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 4. Stock currently in transit (derived from outbound movements of
--    transfers not yet received). In-transit goods belong to no warehouse.
-- ---------------------------------------------------------------------
CREATE
OR REPLACE VIEW v_stock_in_transit AS
SELECT
    m.warehouse_id AS source_warehouse_id,
    t.destination_warehouse_id,
    m.product_id,
    m.variant_id,
    m.item_condition,
    SUM(- m.quantity) AS quantity_in_transit
FROM
    stock_transfer t
    JOIN stock_movement m ON m.stock_event_id = t.stock_event_id
    AND m.quantity < 0
WHERE
    t.transfer_status = 'in_transit'
GROUP BY
    m.warehouse_id,
    t.destination_warehouse_id,
    m.product_id,
    m.variant_id,
    m.item_condition;

-- ---------------------------------------------------------------------
-- 5. Shipped vs received per line, for closed transfers
-- ---------------------------------------------------------------------
CREATE
OR REPLACE VIEW v_stock_transfer_discrepancy AS
SELECT
    t.stock_transfer_id,
    t.stock_event_id,
    o.id AS outbound_movement_id,
    o.product_id,
    o.variant_id,
    - o.quantity AS quantity_shipped,
    COALESCE(SUM(i.quantity), 0) AS quantity_received,
    - o.quantity - COALESCE(SUM(i.quantity), 0) AS quantity_missing
FROM
    stock_transfer t
    JOIN stock_movement o ON o.stock_event_id = t.stock_event_id
    AND o.quantity < 0
    LEFT JOIN stock_movement i ON i.related_movement_id = o.id
WHERE
    t.transfer_status = 'received'
GROUP BY
    t.stock_transfer_id,
    t.stock_event_id,
    o.id,
    o.product_id,
    o.variant_id,
    o.quantity;

-- ---------------------------------------------------------------------
-- Enforced in application code:
--   * source (stock_event.warehouse_id) <> destination_warehouse_id
--   * ship: lock stock rows, verify availability, post outbound movements
--     (movement_type='transfer', quantity < 0, warehouse = source), set
--     transfer_status='in_transit', shipped_at
--   * receive: per outbound movement, post inbound movement(s)
--     (movement_type='transfer', quantity > 0, warehouse = destination,
--     related_movement_id = outbound id; condition may differ, e.g. Damaged),
--     set transfer_status='received', received_at, received_by
--   * a shortfall is resolved by a separate write_off/adjustment event
-- ---------------------------------------------------------------------