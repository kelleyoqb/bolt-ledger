CREATE DATABASE IF NOT EXISTS bolt_ledger
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bolt_ledger;

-- Parent fabric catalog (one-to-many with physical bolts)
CREATE TABLE fabric_skus (
                             sku_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                             vendor_sku VARCHAR(64) NOT NULL UNIQUE,
                             collection_name VARCHAR(120) NOT NULL,
                             colorway VARCHAR(80) NOT NULL,
                             price_per_yard_cents INT UNSIGNED NOT NULL,
                             min_cut_eighths TINYINT UNSIGNED NOT NULL DEFAULT 2, -- 2 = 1/4 yard minimum
                             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Physical bolts on the shop floor
CREATE TABLE fabric_bolts (
                              bolt_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                              sku_id INT UNSIGNED NOT NULL,
                              bolt_barcode VARCHAR(64) NOT NULL UNIQUE,
                              dye_lot VARCHAR(32) DEFAULT NULL,
                              initial_eighths SMALLINT UNSIGNED NOT NULL, -- 120 = 15-yard bolt
                              remaining_eighths SMALLINT UNSIGNED NOT NULL,
                              status ENUM('open', 'reserved_for_kits', 'remnant', 'empty') NOT NULL DEFAULT 'open',
                              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                              CONSTRAINT fk_bolts_sku FOREIGN KEY (sku_id) REFERENCES fabric_skus(sku_id) ON DELETE RESTRICT,
    -- Composite index to keep continuous-cut availability queries fast
                              INDEX idx_sku_status_remaining (sku_id, status, remaining_eighths)
) ENGINE=InnoDB;

-- Append-only audit trail for every inventory change
CREATE TABLE inventory_ledger (
                                  ledger_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                                  bolt_id INT UNSIGNED NOT NULL,
                                  change_eighths SMALLINT NOT NULL, -- Negative for cuts/allocations, positive for adjustments
                                  reason ENUM('cutting_counter_sale', 'online_order', 'kit_allocation', 'remnant_conversion', 'inventory_audit') NOT NULL,
                                  reference_code VARCHAR(64) DEFAULT NULL,
                                  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                  CONSTRAINT fk_ledger_bolt FOREIGN KEY (bolt_id) REFERENCES fabric_bolts(bolt_id) ON DELETE RESTRICT,
                                  INDEX idx_bolt_history (bolt_id, created_at)
) ENGINE=InnoDB;

-- Quilt kits (many-to-many with fabric_skus via kit_bom_components)
CREATE TABLE quilt_kits (
                            kit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                            kit_sku VARCHAR(64) NOT NULL UNIQUE,
                            kit_name VARCHAR(150) NOT NULL,
                            retail_price_cents INT UNSIGNED NOT NULL,
                            kits_assembled INT UNSIGNED NOT NULL DEFAULT 0,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kit_bom_components (
                                    kit_id INT UNSIGNED NOT NULL,
                                    sku_id INT UNSIGNED NOT NULL,
                                    required_eighths_per_kit SMALLINT UNSIGNED NOT NULL,
                                    PRIMARY KEY (kit_id, sku_id),
                                    CONSTRAINT fk_bom_kit FOREIGN KEY (kit_id) REFERENCES quilt_kits(kit_id) ON DELETE CASCADE,
                                    CONSTRAINT fk_bom_sku FOREIGN KEY (sku_id) REFERENCES fabric_skus(sku_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
