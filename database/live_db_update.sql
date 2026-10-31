-- ==============================================================================
-- HOSTINGER LIVE DATABASE UPDATE / MIGRATION SCRIPT
-- Project: Fabrication & Inventory Management Software
-- Target: MySQL 5.7+ / MariaDB 10.3+ (Hostinger phpMyAdmin)
-- Description: Safely adds missing tables, columns, and syncs warehouse locations
-- ==============================================================================

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+05:30';
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. ENSURE WAREHOUSE LOCATIONS TABLE EXISTS
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `warehouse_locations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `location_code` VARCHAR(50) NOT NULL UNIQUE,
  `row_name` VARCHAR(100) DEFAULT NULL,
  `capacity` INT DEFAULT 500,
  `used_units` INT DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'empty',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. ENSURE PRODUCT LOCATIONS TABLE EXISTS
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_locations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `location_id` INT DEFAULT NULL,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `quantity` DECIMAL(12,2) DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_pl_prod` (`product_id`),
  INDEX `idx_pl_loc` (`location_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. ENSURE CUT PIECES TABLE (BUNDLE & METER TRACKING) EXISTS
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cut_pieces` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `original_length` DECIMAL(10,2) DEFAULT NULL,
  `remaining_length` DECIMAL(10,2) NOT NULL,
  `quantity` INT DEFAULT 1,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cp_prod` (`product_id`),
  INDEX `idx_cp_loc` (`location_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. ENSURE SALES INVOICES TABLE EXISTS
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales_invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(100) NOT NULL,
  `quotation_id` INT DEFAULT NULL,
  `customer_id` INT NOT NULL,
  `invoice_date` DATE DEFAULT NULL,
  `due_date` DATE DEFAULT NULL,
  `total_amount` DECIMAL(15,2) DEFAULT 0.00,
  `margin_percent` DECIMAL(8,2) DEFAULT 0.00,
  `discount_percent` DECIMAL(8,2) DEFAULT 0.00,
  `transport_charges` DECIMAL(15,2) DEFAULT 0.00,
  `grand_total` DECIMAL(15,2) DEFAULT 0.00,
  `paid_amount` DECIMAL(15,2) DEFAULT 0.00,
  `payment_status` VARCHAR(50) DEFAULT 'unpaid',
  `payment_method` VARCHAR(50) DEFAULT 'cash',
  `delivery_status` VARCHAR(50) DEFAULT 'pending',
  `status` VARCHAR(50) DEFAULT 'active',
  `created_by` INT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_si_cust` (`customer_id`),
  INDEX `idx_si_num` (`invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. ENSURE SALES INVOICE ITEMS TABLE EXISTS
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales_invoice_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `mode` VARCHAR(50) DEFAULT NULL,
  `quantity` DECIMAL(15,2) NOT NULL DEFAULT 1.00,
  `weight` DECIMAL(15,3) DEFAULT 0.000,
  `size` VARCHAR(100) DEFAULT NULL,
  `base_price` DECIMAL(15,2) DEFAULT 0.00,
  `adjustment` DECIMAL(15,2) DEFAULT 0.00,
  `final_price` DECIMAL(15,2) DEFAULT 0.00,
  `rate` DECIMAL(15,2) DEFAULT 0.00,
  `amount` DECIMAL(15,2) DEFAULT 0.00,
  `total` DECIMAL(15,2) DEFAULT 0.00,
  INDEX `idx_sii_inv` (`invoice_id`),
  INDEX `idx_sii_prod` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. SAFELY ADD MISSING COLUMNS TO EXISTING TABLES (PROCEDURE)
-- ------------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `AddColSafely`;
DELIMITER $$
CREATE PROCEDURE `AddColSafely`(
    IN tblName VARCHAR(64),
    IN colName VARCHAR(64),
    IN colDef TEXT
)
BEGIN
    DECLARE colExists INT DEFAULT 0;
    SELECT COUNT(*) INTO colExists 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = tblName 
      AND COLUMN_NAME = colName;
    
    IF colExists = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tblName, '` ADD COLUMN `', colName, '` ', colDef);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- Add missing columns to `products`
CALL AddColSafely('products', 'location_code', "VARCHAR(50) DEFAULT 'UNASSIGNED'");
CALL AddColSafely('products', 'standard_size', "VARCHAR(100) DEFAULT NULL");
CALL AddColSafely('products', 'calculation_mode', "VARCHAR(50) DEFAULT 'per_piece'");
CALL AddColSafely('products', 'brand_name', "VARCHAR(100) DEFAULT NULL");
CALL AddColSafely('products', 'weight', "VARCHAR(50) DEFAULT '0'");
CALL AddColSafely('products', 'rate', "DECIMAL(15,2) DEFAULT 0.00");

-- Add missing columns to `quotations`
CALL AddColSafely('quotations', 'transport_charges', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('quotations', 'created_by', "INT DEFAULT NULL");
CALL AddColSafely('quotations', 'followup_date', "DATE DEFAULT NULL");
CALL AddColSafely('quotations', 'notes', "TEXT DEFAULT NULL");

-- Add missing columns to `quotation_items`
CALL AddColSafely('quotation_items', 'base_price', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('quotation_items', 'adjustment', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('quotation_items', 'final_price', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('quotation_items', 'amount', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('quotation_items', 'mode', "VARCHAR(50) DEFAULT 'per_piece'");

-- Add missing columns to `sales_invoices`
CALL AddColSafely('sales_invoices', 'delivery_status', "VARCHAR(50) DEFAULT 'pending'");
CALL AddColSafely('sales_invoices', 'transport_charges', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('sales_invoices', 'created_by', "INT DEFAULT NULL");

-- Add missing columns to `purchase_invoices`
CALL AddColSafely('purchase_invoices', 'approval_status', "VARCHAR(50) DEFAULT 'approved'");
CALL AddColSafely('purchase_invoices', 'payment_terms', "VARCHAR(100) DEFAULT NULL");
CALL AddColSafely('purchase_invoices', 'due_date', "DATE DEFAULT NULL");
CALL AddColSafely('purchase_invoices', 'tax_rate', "DECIMAL(8,2) DEFAULT 0.00");
CALL AddColSafely('purchase_invoices', 'discount', "DECIMAL(15,2) DEFAULT 0.00");
CALL AddColSafely('purchase_invoices', 'net_amount', "DECIMAL(15,2) DEFAULT 0.00");

-- Clean up helper procedure
DROP PROCEDURE IF EXISTS `AddColSafely`;

-- ------------------------------------------------------------------------------
-- 7. SEED DEFAULT WAREHOUSE LOCATIONS IF EMPTY
-- ------------------------------------------------------------------------------
INSERT IGNORE INTO `warehouse_locations` (`location_code`, `row_name`, `capacity`, `used_units`, `description`, `status`) VALUES
('A1', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS square tubes', 'empty'),
('A2', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS rectangular pipes', 'empty'),
('A3', 'Row A - Steel Pipes', 400, 0, 'Seamless pipes and hollow sections', 'empty'),
('B1', 'Row B - Fasteners', 1000, 0, 'Profile sheets and roofing fasteners', 'empty'),
('B2', 'Row B - Fasteners', 1000, 0, 'Coated roofing sheets and anchor bolts', 'empty'),
('B3', 'Row B - Fasteners', 1000, 0, 'Flats, angles, and hardware fittings', 'empty'),
('C1', 'Row C - Plates/Sheets', 300, 0, 'Hot rolled and cold rolled sheets', 'empty'),
('C2', 'Row C - Plates/Sheets', 300, 0, 'Chequered plates, channels, and cement boards', 'empty'),
('C3', 'Row C - Plates/Sheets', 300, 0, 'Plain GI sheets and coated roofing sheets', 'empty'),
('D1', 'Row D - Angles & Channels', 600, 0, 'Heavy MS Channels (100x50mm)', 'empty'),
('D2', 'Row D - Angles & Channels', 600, 0, 'Equal and unequal steel angles', 'empty'),
('D3', 'Row D - Angles & Channels', 600, 0, 'T-bars and beam sections', 'empty');

-- ------------------------------------------------------------------------------
-- 8. SYNCHRONIZE WAREHOUSE LOCATIONS CAPACITY & DYNAMIC STATUS
-- ------------------------------------------------------------------------------
-- Update used_units by aggregating products in each location
UPDATE `warehouse_locations` wl
LEFT JOIN (
    SELECT 
        UPPER(TRIM(COALESCE(pl.location_code, p.location_code))) AS loc_code,
        SUM(COALESCE(pl.quantity, p.quantity, 0)) AS total_qty
    FROM `products` p
    LEFT JOIN `product_locations` pl ON p.product_id = pl.product_id
    WHERE (p.location_code IS NOT NULL AND p.location_code != '' AND UPPER(p.location_code) != 'UNASSIGNED')
       OR (pl.location_code IS NOT NULL AND pl.location_code != '' AND UPPER(pl.location_code) != 'UNASSIGNED')
    GROUP BY loc_code
) agg ON UPPER(TRIM(wl.location_code)) = agg.loc_code
SET 
    wl.used_units = COALESCE(agg.total_qty, 0),
    wl.status = CASE 
        WHEN COALESCE(agg.total_qty, 0) <= 0 THEN 'empty'
        WHEN COALESCE(agg.total_qty, 0) < wl.capacity THEN 'partial'
        ELSE 'occupied'
    END;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- Migration complete message
SELECT 'Live Database Schema & Warehouse Locations Successfully Updated!' AS result;

