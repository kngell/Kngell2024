DROP TABLE IF EXISTS `stock_item_event`;

CREATE TABLE
    stock_item_event (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        stock_item_id BIGINT UNSIGNED NOT NULL,
        from_status ENUM (
            'received',
            'quarantined',
            'available',
            'rejected',
            'depleted'
        ) NULL,
        to_status ENUM (
            'received',
            'quarantined',
            'available',
            'rejected',
            'depleted'
        ) NOT NULL,
        quantity INT (11) NOT NULL, -- how many units transitioned
        occurred_at DATETIME NOT NULL,
        caused_by_type VARCHAR(64) NULL, -- 'stock_event' | 'quality_inspection' | 'sale' | 'recall' | ...
        caused_by_id BIGINT UNSIGNED NULL,
        note TEXT NULL, -- QC remarks, recall reason, etc.
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_sile_item FOREIGN KEY (stock_item_id) REFERENCES stock_item (id) ON DELETE RESTRICT,
        INDEX idx_sile_item (stock_item_id, occurred_at),
        INDEX idx_sile_to (to_status)
    );