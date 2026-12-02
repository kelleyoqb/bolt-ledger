USE bolt_ledger;

-- Clear existing sample data in safe foreign-key order
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE kit_bom_components;
TRUNCATE TABLE quilt_kits;
TRUNCATE TABLE inventory_ledger;
TRUNCATE TABLE fabric_bolts;
TRUNCATE TABLE fabric_skus;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Fabric SKUs
INSERT INTO fabric_skus (sku_id, vendor_sku, collection_name, colorway, price_per_yard_cents, min_cut_eighths) VALUES
                                                                                                                   (1, 'MODA-9900-98',    'Bella Solids',       'White Bleached', 1299, 2),
                                                                                                                   (2, 'MODA-9900-184',   'Bella Solids',       'Country Red',    1299, 2),
                                                                                                                   (3, 'RLB-C14020-BLUE', 'Riley Blake Basics', 'Denim Floral',   1399, 2);

-- 2. Physical Bolts (120 eighths = 15-yard bolt)
INSERT INTO fabric_bolts (bolt_id, sku_id, bolt_barcode, dye_lot, initial_eighths, remaining_eighths, status) VALUES
                                                                                                                  (1, 1, 'BOLT-1001', 'DL-2026A', 120,  96, 'open'),    -- 12 yds left
                                                                                                                  (2, 1, 'BOLT-1002', 'DL-2026B', 120, 120, 'open'),    -- 15 yds left
                                                                                                                  (3, 2, 'BOLT-1003', 'DL-2026A', 120,  18, 'open'),    -- 2 1/4 yds left (tight stock for testing)
                                                                                                                  (4, 3, 'BOLT-1004', 'RB-09',    120,  40, 'open'),    -- 5 yds left
                                                                                                                  (5, 3, 'BOLT-1005', 'RB-08',    120,   6, 'remnant'); -- 3/4 yd remnant (ignored for new cuts)

-- 3. Reconciled Ledger History
INSERT INTO inventory_ledger (bolt_id, change_eighths, reason, reference_code) VALUES
                                                                                   (1,  120, 'inventory_audit',      'INIT-BOLT-1001'),
                                                                                   (1,  -24, 'cutting_counter_sale', 'TICKET-401'),
                                                                                   (2,  120, 'inventory_audit',      'INIT-BOLT-1002'),
                                                                                   (3,  120, 'inventory_audit',      'INIT-BOLT-1003'),
                                                                                   (3, -102, 'online_order',         'WEB-8821'),
                                                                                   (4,  120, 'inventory_audit',      'INIT-BOLT-1004'),
                                                                                   (4,  -80, 'cutting_counter_sale', 'TICKET-419'),
                                                                                   (5,  120, 'inventory_audit',      'INIT-BOLT-1005'),
                                                                                   (5, -114, 'remnant_conversion',   'REM-1005');

-- 4. Quilt Kit & Many-to-Many Bill of Materials (BOM)
INSERT INTO quilt_kits (kit_id, kit_sku, kit_name, retail_price_cents, kits_assembled) VALUES
    (1, 'KIT-OHIO-STAR', 'Classic Ohio Star Throw Kit', 8999, 0);

INSERT INTO kit_bom_components (kit_id, sku_id, required_eighths_per_kit) VALUES
                                                                              (1, 1, 12), -- 1 1/2 yds White Bleached per kit
                                                                              (1, 2,  6), -- 3/4 yd Country Red per kit
                                                                              (1, 3,  8); -- 1 yd Denim Floral per kit
