-- =========================================================
-- Hostinger MySQL Import — Full Schema + Current Local Data
-- Project: Fabrication & Inventory Management Software
-- Import this ONCE via hPanel > phpMyAdmin > your database > Import
-- =========================================================

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
START TRANSACTION;
SET time_zone = '+05:30';
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(50) DEFAULT 'admin',
  `status` VARCHAR(50) DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `customers`;
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `company` VARCHAR(255) DEFAULT NULL,
  `contact_person` VARCHAR(255) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `additional_info` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `category`;
CREATE TABLE IF NOT EXISTS `category` (
  `cid` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `subcategories`;
CREATE TABLE IF NOT EXISTS `subcategories` (
  `subcategory_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT DEFAULT NULL,
  `subcategory_name` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT DEFAULT NULL,
  `subcategory_id` INT DEFAULT NULL,
  `product_name` VARCHAR(255) DEFAULT NULL,
  `calculation_mode` VARCHAR(50) DEFAULT NULL,
  `brand_name` VARCHAR(100) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `weight` VARCHAR(100) DEFAULT NULL,
  `size` VARCHAR(100) DEFAULT NULL,
  `rate` DECIMAL(12,2) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `quality_grade` VARCHAR(100) DEFAULT NULL,
  `standard_size` VARCHAR(100) DEFAULT NULL,
  `specifications` TEXT DEFAULT NULL,
  `colour` VARCHAR(100) DEFAULT NULL,
  `base_price` DECIMAL(12,2) DEFAULT NULL,
  `price_unit` VARCHAR(50) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `ordering_instructions` TEXT DEFAULT NULL,
  `delivery_instructions` TEXT DEFAULT NULL,
  `zone` VARCHAR(50) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `products1`;
CREATE TABLE IF NOT EXISTS `products1` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_name` VARCHAR(255) DEFAULT NULL,
  `calculation_mode` VARCHAR(50) DEFAULT NULL,
  `weight` VARCHAR(100) DEFAULT NULL,
  `rate` DECIMAL(12,2) DEFAULT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `products3`;
CREATE TABLE IF NOT EXISTS `products3` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_name` VARCHAR(255) DEFAULT NULL,
  `mode_of_calculation` VARCHAR(50) DEFAULT NULL,
  `price` DECIMAL(12,2) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `warehouse_locations`;
CREATE TABLE IF NOT EXISTS `warehouse_locations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `row_name` VARCHAR(255) DEFAULT NULL,
  `capacity` INT DEFAULT 500,
  `used_units` INT DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'empty',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_wh_loc_code` (`location_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_locations`;
CREATE TABLE IF NOT EXISTS `product_locations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT DEFAULT NULL,
  `location_id` INT DEFAULT NULL,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_variations`;
CREATE TABLE IF NOT EXISTS `product_variations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT DEFAULT NULL,
  `variation_name` VARCHAR(255) DEFAULT NULL,
  `length` VARCHAR(100) DEFAULT NULL,
  `thickness` VARCHAR(100) DEFAULT NULL,
  `size` VARCHAR(100) DEFAULT NULL,
  `color` VARCHAR(100) DEFAULT NULL,
  `rate` DECIMAL(12,2) DEFAULT NULL,
  `stock_quantity` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `cut_pieces`;
CREATE TABLE IF NOT EXISTS `cut_pieces` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT DEFAULT NULL,
  `original_length` DECIMAL(12,3) DEFAULT NULL,
  `remaining_length` DECIMAL(12,3) DEFAULT NULL,
  `quantity` INT DEFAULT 1,
  `location_code` VARCHAR(50) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `purchase_invoices`;
CREATE TABLE IF NOT EXISTS `purchase_invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `purchase_id` INT DEFAULT NULL,
  `invoice_number` VARCHAR(100) DEFAULT NULL,
  `invoice_no` VARCHAR(100) DEFAULT NULL,
  `invoice_date` DATE DEFAULT NULL,
  `supplier_name` VARCHAR(255) DEFAULT NULL,
  `party_name` VARCHAR(255) DEFAULT NULL,
  `delivery_details` TEXT DEFAULT NULL,
  `driver_name` VARCHAR(255) DEFAULT NULL,
  `vehicle_no` VARCHAR(100) DEFAULT NULL,
  `driver_contact` VARCHAR(50) DEFAULT NULL,
  `payment_terms` VARCHAR(255) DEFAULT NULL,
  `due_date` DATE DEFAULT NULL,
  `tax_rate` DECIMAL(8,2) DEFAULT 0.00,
  `discount` DECIMAL(12,2) DEFAULT 0.00,
  `net_amount` DECIMAL(12,2) DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `purchase_items`;
CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT DEFAULT NULL,
  `purchase_invoice_id` INT DEFAULT NULL,
  `product_id` INT DEFAULT NULL,
  `mode` VARCHAR(50) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `weight` DECIMAL(12,3) DEFAULT 0.000,
  `size` VARCHAR(100) DEFAULT NULL,
  `rate` DECIMAL(12,2) DEFAULT 0.00,
  `amount` DECIMAL(12,2) DEFAULT 0.00,
  `total` DECIMAL(12,2) DEFAULT 0.00,
  `additional_info` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `quotations`;
CREATE TABLE IF NOT EXISTS `quotations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT DEFAULT NULL,
  `quotation_number` VARCHAR(100) DEFAULT NULL,
  `quotation_date` DATE DEFAULT NULL,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `margin_percent` DECIMAL(8,2) DEFAULT 0.00,
  `discount_percent` DECIMAL(8,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `status` VARCHAR(50) DEFAULT 'pending',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `quotation_items`;
CREATE TABLE IF NOT EXISTS `quotation_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quotation_id` INT DEFAULT NULL,
  `product_id` INT DEFAULT NULL,
  `mode` VARCHAR(50) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `weight` DECIMAL(12,3) DEFAULT 0.000,
  `size` VARCHAR(100) DEFAULT NULL,
  `base_price` DECIMAL(12,2) DEFAULT NULL,
  `adjustment` DECIMAL(12,2) DEFAULT 0.00,
  `final_price` DECIMAL(12,2) DEFAULT NULL,
  `rate` DECIMAL(12,2) DEFAULT 0.00,
  `amount` DECIMAL(12,2) DEFAULT 0.00,
  `total` DECIMAL(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `quotation_followups`;
CREATE TABLE IF NOT EXISTS `quotation_followups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quotation_id` INT DEFAULT NULL,
  `followup_date` DATE DEFAULT NULL,
  `method` VARCHAR(100) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
DROP TABLE IF EXISTS `stock_logs`;
CREATE TABLE IF NOT EXISTS `stock_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT DEFAULT NULL,
  `stock_type` VARCHAR(50) DEFAULT NULL,
  `quantity` INT DEFAULT 0,
  `remarks` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- Data (exported from local machine)
-- =========================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Admin', 'admin@example.com', '0192023a7bbd73250516f069df18b500', 'admin', 'active', '2026-08-27 04:58:27'),
(86, 'Sales Manager', 'sales@gmail.com', '0ad80eb119d9bf7775aa23786b05b391', 'sales', '1', '2026-08-27 07:10:15');

INSERT INTO `customers` (`id`, `name`, `phone`, `company`, `contact_person`, `address`, `additional_info`, `created_at`) VALUES
(2, 'Pramod Das', '08767049312', 'Cosmic Solutions', 'Pramod Das', '38 1 Khairikhattem', '', '2026-08-25 14:34:56'),
(3, 'Kalyani Patil', '7867890343', ' Nanak Hardware ', 'Kalyani', 'Panaji, Goa', '', '2026-08-27 05:00:52');

INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(2, 'GI & MS Hollow Tubes', 'Square and rectangular structural hollow sections in Galvanized Iron and Mild Steel'),
(3, 'GI Round Pipes & Tubes', 'Galvanized round pipes for plumbing, scaffolding, boundary posts, and structure'),
(4, 'Roofing & Profile Sheets', 'Colour coated and bare profile sheets in Georoof, JSW, and TATA Bluescope'),
(5, 'MS & Plain/Chequered Plates', 'Hot Rolled sheets, MS Chequered floor plates, and Plain GI sheets'),
(6, 'Structural Steel Flats, Angles & Channels', 'Hot rolled structural shapes, MS flats, equal angles, and heavy channels'),
(7, 'Fabrication Hardware & Fasteners', 'Heavy anchor fasteners, self-drilling screws, bolts and installation accessories'),
(8, 'EcoPro Cement Fiber Boards & Planks', 'Fire-rated and water-resistant fiber cement boards and architectural wood planks');

INSERT INTO `subcategories` (`subcategory_id`, `category_id`, `subcategory_name`, `description`, `created_at`) VALUES
(1, 2, 'GI Square Tubes (Standard)', 'Square hollow section GI tubes for frames, railings and fabrication', '2026-08-25 13:57:52'),
(2, 2, 'GI Rectangular Tubes', 'Rectangular hollow sections for gates, purlins, and heavy trusses', '2026-08-25 13:57:52'),
(3, 3, 'GI Round Pipes (Medium - 1.6mm & 2.0mm)', 'Laxmi and Lloyd standard round pipes', '2026-08-25 13:57:52'),
(4, 4, 'Georoof Profile Sheets (0.45mm)', 'Georoof premium corrugated and trapezoidal roofing sheets', '2026-08-25 13:57:52'),
(5, 4, 'JSW Colour Coated Sheets (0.45mm C+)', 'JSW Colouron+ pre-painted galvanized iron profile sheets', '2026-08-25 13:57:52'),
(6, 4, 'TATA Red Profile Sheets (0.47mm)', 'TATA Bluescope Colorbond architectural roofing sheets', '2026-08-25 13:57:52'),
(7, 5, 'Hot Rolled (HR) MS Sheets', 'Heavy industrial steel plates for laser cutting, base plates and tanks', '2026-08-25 13:57:52'),
(8, 5, 'MS Chequered Floor Plates', 'Diamond/teardrop pattern anti-skid floor plates for stairs and ramps', '2026-08-25 13:57:52'),
(9, 5, 'Plain Galvanized (GI) Sheets', 'Corrosion resistant zinc-coated plain sheets for ducting and panels', '2026-08-25 13:57:52'),
(10, 6, 'MS Heavy Flats', 'Solid flat steel bars for grills, frames, brackets and bracing', '2026-08-25 13:57:52'),
(11, 6, 'MS Structural Angles & Channels', 'Load-bearing angles and channels for sheds, purlins and columns', '2026-08-25 13:57:52'),
(12, 7, 'GI Heavy Anchor Fasteners', 'Heavy duty concrete and structural anchor bolts', '2026-08-25 13:57:53'),
(13, 8, 'EcoPro Heavy Cement Boards', 'Heavy duty exterior and interior partitions and ceiling panels', '2026-08-25 13:57:53'),
(14, 8, 'EcoPro Architectural Textured Planks', 'Wood-textured fiber cement siding planks for exterior cladding', '2026-08-25 13:57:53');

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `calculation_mode`, `brand_name`, `quantity`, `weight`, `size`, `rate`, `image`, `created_at`, `location_code`, `subcategory_id`, `quality_grade`, `standard_size`, `specifications`, `colour`, `base_price`, `price_unit`, `description`, `ordering_instructions`, `delivery_instructions`, `zone`) VALUES
(3, 2, '20x20x1.40mm GI Square Tube', 'per_piece', 'Standard GI', 50, '5.0 kg', NULL, 780, NULL, '2026-08-25 13:58:17', 'C2', 1, 'Commercial Grade A', '20x20mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 2, '20x20x1.60mm GI Square Tube', 'per_piece', 'Standard GI', 38, '5.8 kg', NULL, 498, NULL, '2026-08-25 13:58:17', 'A1', 1, 'Commercial Grade A', '20x20mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 2, '25x25x1.60mm GI Square Tube', 'per_piece', 'Standard GI', 0, '7.2 kg', NULL, 620, NULL, '2026-08-25 13:58:17', 'A1', 1, 'Commercial Grade A', '25x25mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 2, '40x40x2.00mm GI Square Tube', 'per_piece', 'Standard GI', 28, '14.5 kg', NULL, 1245, NULL, '2026-08-25 13:58:17', 'A2', 1, 'Heavy Structural Grade', '40x40mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 2, '50x50x2.00mm GI Square Tube', 'per_piece', 'Standard GI', 22, '18.2 kg', NULL, 1565, NULL, '2026-08-25 13:58:17', 'A2', 1, 'Heavy Structural Grade', '50x50mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 2, '40x20x1.60mm GI Rectangular Tube', 'per_piece', 'Standard GI', 30, '8.8 kg', NULL, 755, NULL, '2026-08-25 13:58:18', 'A2', 2, 'Commercial Grade A', '40x20mm', '6.0 Meter Standard Pipe', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 2, '50x25x2.00mm GI Rectangular Tube', 'per_piece', 'Standard GI', 25, '13.5 kg', NULL, 1160, NULL, '2026-08-25 13:58:18', 'A2', 2, 'Heavy Structural Grade', '50x25mm', '6.0 Meter Standard Pipe', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 3, '15mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 60, '5.2 kg', NULL, 480, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '15mm (1/2")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 3, '15mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 20, '6.4 kg', NULL, 580, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '15mm (1/2")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 3, '25mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 48, '8.5 kg', NULL, 760, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '25mm (1")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 3, '32mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 35, '12.0 kg', NULL, 1050, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '32mm (1.25")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 3, '40mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 30, '14.8 kg', NULL, 1280, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '40mm (1.5")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 3, '50mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 26, '18.5 kg', NULL, 1620, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '50mm (2")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(16, 4, '8ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 75, '7.8 kg', NULL, 140, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '8 Feet (2.44m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 4, '10ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 80, '9.8 kg', NULL, 140, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '10 Feet (3.05m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 4, '12ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 65, '11.7 kg', NULL, 140, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '12 Feet (3.66m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 4, '14ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 10, '13.7 kg', NULL, 140, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '14 Feet (4.27m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(20, 4, '8ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 50, '8.2 kg', NULL, 160, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '8 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(21, 4, '10ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 60, '10.2 kg', NULL, 160, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '10 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 4, '12ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 45, '12.3 kg', NULL, 160, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '12 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(23, 4, '8ft TATA Red (0.47mm) Profile Sheet', 'per_foot', 'TATA Bluescope', 40, '8.6 kg', NULL, 175, NULL, '2026-08-25 13:58:18', 'B2', 6, '0.47mm Heavy Grade', '8 Feet', 'Colorbond XRW Steel, Terracotta Red Finish', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(24, 4, '10ft TATA Red (0.47mm) Profile Sheet', 'per_foot', 'TATA Bluescope', 40, '10.8 kg', NULL, 175, NULL, '2026-08-25 13:58:18', 'B2', 6, '0.47mm Heavy Grade', '10 Feet', 'Colorbond XRW Steel, Terracotta Red Finish', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(25, 5, '8x4x16G [1.50mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 20, '35.0 kg', NULL, 2730, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 5, '8x4x14G [2.00mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 18, '46.5 kg', NULL, 3627, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(27, 5, '8x4x10G [3.00mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 15, '70.0 kg', NULL, 5460, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(28, 5, '8x4x2mm MS Chequered Plate', 'per_piece', 'Structural MS', 16, '48.0 kg', NULL, 3936, NULL, '2026-08-25 13:58:18', 'C2', 8, 'Standard Industrial', '8x4 Feet', 'Anti-Skid Raised Teardrop Pattern', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(29, 5, '8x4x3mm MS Chequered Plate', 'per_piece', 'Structural MS', 4, '72.0 kg', NULL, 5904, NULL, '2026-08-25 13:58:18', 'C2', 8, 'Standard Industrial', '8x4 Feet', 'Anti-Skid Raised Teardrop Pattern', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(30, 5, '8x4x24swg [0.60mm] Plain GI Sheet', 'per_piece', 'JSW / National', 30, '14.5 kg', NULL, 1334, NULL, '2026-08-25 13:58:18', 'C3', 9, 'Commercial GI', '8x4 Feet', '120 GSM Zinc Coating, Zero Spangle', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(31, 5, '8x4x20swg [1.00mm] Plain GI Sheet', 'per_piece', 'JSW / National', 25, '24.0 kg', NULL, 2208, NULL, '2026-08-25 13:58:18', 'C3', 9, 'Commercial GI', '8x4 Feet', '120 GSM Zinc Coating, Zero Spangle', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(32, 6, '12x5mm MS Flat (Length 6m)', 'per_meter', 'Standard Steel', 40, '2.8 kg', NULL, 78, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Commercial Structural', '12x5mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(33, 6, '25x5mm MS Flat (Length 6m)', 'per_meter', 'Standard Steel', 3, '5.9 kg', NULL, 155, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Commercial Structural', '25x5mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(34, 6, '50x6mm MS Heavy Flat (Length 6m)', 'per_meter', 'Standard Steel', 35, '14.1 kg', NULL, 320, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Heavy Structural', '50x6mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(35, 6, '50x50x5mm MS Equal Angle (6m)', 'per_meter', 'Jindal / SAIL', 30, '22.8 kg', NULL, 310, NULL, '2026-08-25 13:58:18', 'B3', 11, 'Structural Grade', '50x50x5mm', 'IS 2062 Grade E250, 6m Length (3.8 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(36, 6, '75x40mm MS Structural Channel (6m)', 'per_meter', 'Tata Structura / SAIL', 25, '42.6 kg', NULL, 580, NULL, '2026-08-25 13:58:18', 'B3', 11, 'Structural Grade', '75x40mm (ISMC 75)', 'IS 2062 Grade E250, 6m Length (7.1 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(37, 6, '100x50mm MS Structural Channel (6m)', 'per_meter', 'Tata Structura / SAIL', 200, '57.0 kg', NULL, 780, NULL, '2026-08-25 13:58:18', 'C2', 11, 'Heavy Structural Grade', '100x50mm (ISMC 100)', 'IS 2062 Grade E250, 6m Length (9.5 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(38, 7, '10x75mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 500, '0.08 kg', NULL, 18, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '10x75mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(39, 7, '10x100mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 450, '0.10 kg', NULL, 22, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '10x100mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(40, 7, '12x75mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 300, '0.12 kg', NULL, 28, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '12x75mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(41, 7, '12x100mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 350, '0.15 kg', NULL, 34, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '12x100mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(42, 8, '8x4x6mm EcoPro Cement Board', 'per_piece', 'EcoPro', 10, '25.0 kg', NULL, 850, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'High Density Autoclaved Fiber Cement Board, 6mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(43, 8, '8x4x8mm EcoPro Cement Board', 'per_piece', 'EcoPro', 35, '33.0 kg', NULL, 1120, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'High Density Autoclaved Fiber Cement Board, 8mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(44, 8, '8x4x10mm EcoPro Cement Board', 'per_piece', 'EcoPro', 25, '42.0 kg', NULL, 1380, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'Heavy Duty Partition Cement Board, 10mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(45, 8, '8x4x12mm EcoPro Cement Board', 'per_piece', 'EcoPro', 10, '50.0 kg', NULL, 1650, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Heavy Load Grade', '8x4 Feet (2440x1220mm)', 'Heavy Duty Partition Cement Board, 12mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(46, 8, '6" x 10ft (8mm) Wooden Textured Plank', 'per_piece', 'EcoPro', 110, '6.5 kg', NULL, 320, NULL, '2026-08-25 13:58:18', 'C2', 14, 'Architectural Cladding Grade', '150mm x 3050mm (8mm)', 'Cedar Wood Textured Autoclaved Siding Plank', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

INSERT INTO `warehouse_locations` (`id`, `location_code`, `row_name`, `capacity`, `used_units`, `description`, `status`, `created_at`) VALUES
(1, 'A1', 'Row A - Steel Pipes', 500, 0, 'Occupied with standard steel pipes', 'occupied', '2026-08-13 15:17:11'),
(2, 'A2', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS pipes', 'empty', '2026-08-13 15:17:11'),
(3, 'A3', 'Row A - Steel Pipes', 400, 250, 'Seamless pipes and hollow sections', 'partial', '2026-08-13 15:17:11'),
(4, 'B1', 'Row B - Fasteners', 1000, 800, 'High tensile bolts, nuts and washers', 'occupied', '2026-08-13 15:17:11'),
(5, 'B2', 'Row B - Fasteners', 1000, 0, 'Anchor bolts and threaded rods', 'empty', '2026-08-13 15:17:11'),
(6, 'B3', 'Row B - Fasteners', 1000, 450, 'Stainless steel hardware fittings', 'partial', '2026-08-13 15:17:11'),
(7, 'C1', 'Row C - Plates/Sheets', 300, 300, 'Hot rolled and cold rolled sheets', 'occupied', '2026-08-13 15:17:11'),
(8, 'C2', 'Row C - Plates/Sheets', 300, 255, 'Chequered plates and galvanized sheets', 'occupied', '2026-08-13 15:17:11'),
(9, 'C3', 'Row C - Plates/Sheets', 300, 120, 'Coated roofing sheets', 'partial', '2026-08-13 15:17:11'),
(10, 'D1', 'Row D - Angles & Channels', 600, 600, 'Heavy MS Channels (100x50mm)', 'occupied', '2026-08-13 15:17:11'),
(11, 'D2', 'Row D - Angles & Channels', 600, 0, 'Equal and unequal steel angles', 'empty', '2026-08-13 15:17:11'),
(12, 'D3', 'Row D - Angles & Channels', 600, 200, 'T-bars and beam sections', 'partial', '2026-08-13 15:17:11');

INSERT INTO `product_locations` (`id`, `product_id`, `location_id`, `location_code`, `quantity`, `updated_at`) VALUES
(1, 37, NULL, 'C2', 200, '2026-08-25 14:49:55'),
(2, 3, NULL, 'C2', 5, '2026-08-25 14:50:19'),
(3, 46, NULL, 'C2', 50, '2026-08-26 05:32:45');

INSERT INTO `purchase_invoices` (`id`, `purchase_id`, `invoice_number`, `invoice_no`, `invoice_date`, `supplier_name`, `party_name`, `delivery_details`, `driver_name`, `vehicle_no`, `driver_contact`, `total_amount`, `grand_total`, `created_at`, `payment_terms`, `due_date`, `tax_rate`, `discount`, `net_amount`) VALUES
(1, NULL, 'PINV-260825-326', 'PINV-260825-326', '2026-08-25', 'JSW Steel Ltd', 'JSW Steel Ltd', 'Material unloaded and inspected at primary warehouse.', 'Warehouse Logistics Driver', 'MH-12-TRUCK-01', '9876543210', 150000, 177000, '2026-08-25 14:49:55', NULL, NULL, 0, 0, 0),
(2, NULL, 'PINV-TEST-1787669419', 'PINV-TEST-1787669419', '2026-08-25', 'Tata Bluescope Steel Ltd', 'Tata Bluescope Steel Ltd', 'Delivered to yard', 'John Doe', 'MH-12-1234', '9876543210', 156000, 156000, '2026-08-25 14:50:19', NULL, NULL, 0, 0, 0),
(3, NULL, 'PINV-260826-115', 'PINV-260826-115', '2026-08-26', 'JSW Steel Ltd', 'JSW Steel Ltd', 'Material unloaded and inspected at primary warehouse.', 'Warehouse Logistics Driver', 'MH-12-TRUCK-01', '9876543210', 1600, 1888, '2026-08-26 05:32:45', NULL, NULL, 0, 0, 0);

INSERT INTO `purchase_items` (`id`, `invoice_id`, `purchase_invoice_id`, `product_id`, `mode`, `quantity`, `weight`, `size`, `rate`, `amount`, `total`, `additional_info`) VALUES
(1, 1, 1, 37, 'per_meter', 200, 11400, NULL, 780, 156000, 156000, ''),
(2, 2, 2, 3, 'per_meter', 5, 285, NULL, 780, 3900, 3900, 'Test Entry'),
(3, 3, 3, 46, 'per_piece', 50, 600, NULL, 320, 16000, 16000, '');

INSERT INTO `quotations` (`id`, `customer_id`, `quotation_number`, `quotation_date`, `total_amount`, `margin_percent`, `discount_percent`, `grand_total`, `status`, `created_at`, `created_by`) VALUES
(2, 2, 'QUO-1787668689', NULL, 36752.6, 5, 10, 34914.97, 'final', '2026-08-25 14:38:09', NULL),
(3, 2, 'QUO-1787723555', NULL, 35660, 0, 0, 35660, 'final', '2026-08-26 05:52:35', NULL),
(4, 3, 'QUO-1787806941', NULL, 63270, 0, 10, 56943, 'final', '2026-08-27 05:02:21', 1),
(5, 3, 'QUO-1787807495', NULL, 37100, 0, 10, 33390, 'final', '2026-08-27 05:11:35', 86);

INSERT INTO `quotation_items` (`id`, `quotation_id`, `product_id`, `mode`, `quantity`, `weight`, `size`, `base_price`, `adjustment`, `final_price`, `rate`, `total`, `amount`) VALUES
(2, 2, 37, 'Per Meter', 20, NULL, NULL, 780, 0.13, 780.13, 780.13, 15602.6, 15602.6),
(3, 2, 33, 'Per Meter', 30, NULL, NULL, 155, 0, 155, 155, 4650, 4650),
(4, 2, 45, 'Per Piece', 10, NULL, NULL, 1650, 0, 1650, 1650, 16500, 16500),
(5, 3, 32, 'Per Meter', 20, NULL, NULL, 78, 0, 78, 78, 1560, 1560),
(6, 3, 33, 'Per Meter', 12, NULL, NULL, 155, 0, 155, 155, 1860, 1860),
(7, 3, 5, 'Per Piece', 52, NULL, NULL, 620, 0, 620, 620, 32240, 32240),
(8, 4, 19, 'Per Foot', 30, NULL, NULL, 140, 1, 141, 141, 4230, 4230),
(9, 4, 29, 'Per Piece', 10, NULL, NULL, 5904, 0, 5904, 5904, 59040, 59040),
(10, 5, 11, 'Per Piece', 20, NULL, NULL, 580, 0, 580, 580, 11600, 11600),
(11, 5, 42, 'Per Piece', 30, NULL, NULL, 850, 0, 850, 850, 25500, 25500);

INSERT INTO `quotation_followups` (`id`, `quotation_id`, `followup_date`, `method`, `notes`, `created_at`) VALUES
(1, 2, '2026-08-28', 'call', 'valid for 7 days', '2026-08-25 14:38:09'),
(2, 3, '2026-08-29', 'call', 'valid for 7 days', '2026-08-26 05:52:35'),
(3, 4, '2026-08-30', 'call', '7 days ', '2026-08-27 05:02:21'),
(4, 5, '2026-08-30', 'call', '3 days', '2026-08-27 05:11:35');

INSERT INTO `stock_logs` (`id`, `product_id`, `stock_type`, `quantity`, `remarks`, `created_at`) VALUES
(2, 3, 'IN', 45, 'Initial stock intake from Excel Catalog (20x20x1.40mm GI Square Tube, Initial: 45)', '2026-08-25 13:58:17'),
(3, 4, 'IN', 38, 'Initial stock intake from Excel Catalog (20x20x1.60mm GI Square Tube, Initial: 38)', '2026-08-25 13:58:17'),
(4, 5, 'IN', 52, 'Initial stock intake from Excel Catalog (25x25x1.60mm GI Square Tube, Initial: 52)', '2026-08-25 13:58:17'),
(5, 6, 'IN', 28, 'Initial stock intake from Excel Catalog (40x40x2.00mm GI Square Tube, Initial: 28)', '2026-08-25 13:58:17'),
(6, 7, 'IN', 22, 'Initial stock intake from Excel Catalog (50x50x2.00mm GI Square Tube, Initial: 22)', '2026-08-25 13:58:17'),
(7, 8, 'IN', 30, 'Initial stock intake from Excel Catalog (40x20x1.60mm GI Rectangular Tube, Initial: 30)', '2026-08-25 13:58:18'),
(8, 9, 'IN', 25, 'Initial stock intake from Excel Catalog (50x25x2.00mm GI Rectangular Tube, Initial: 25)', '2026-08-25 13:58:18'),
(9, 10, 'IN', 60, 'Initial stock intake from Excel Catalog (15mm Laxmi GI Pipe (1.60mm), Initial: 60)', '2026-08-25 13:58:18'),
(10, 11, 'IN', 40, 'Initial stock intake from Excel Catalog (15mm Lloyd GI Pipe (2.00mm), Initial: 40)', '2026-08-25 13:58:18'),
(11, 12, 'IN', 48, 'Initial stock intake from Excel Catalog (25mm Laxmi GI Pipe (1.60mm), Initial: 48)', '2026-08-25 13:58:18'),
(12, 13, 'IN', 35, 'Initial stock intake from Excel Catalog (32mm Lloyd GI Pipe (2.00mm), Initial: 35)', '2026-08-25 13:58:18'),
(13, 14, 'IN', 30, 'Initial stock intake from Excel Catalog (40mm Lloyd GI Pipe (2.00mm), Initial: 30)', '2026-08-25 13:58:18'),
(14, 15, 'IN', 26, 'Initial stock intake from Excel Catalog (50mm Laxmi GI Pipe (1.60mm), Initial: 26)', '2026-08-25 13:58:18'),
(15, 16, 'IN', 75, 'Initial stock intake from Excel Catalog (8ft Georoof Sheet (0.45mm), Initial: 75)', '2026-08-25 13:58:18'),
(16, 17, 'IN', 80, 'Initial stock intake from Excel Catalog (10ft Georoof Sheet (0.45mm), Initial: 80)', '2026-08-25 13:58:18'),
(17, 18, 'IN', 65, 'Initial stock intake from Excel Catalog (12ft Georoof Sheet (0.45mm), Initial: 65)', '2026-08-25 13:58:18'),
(18, 19, 'IN', 40, 'Initial stock intake from Excel Catalog (14ft Georoof Sheet (0.45mm), Initial: 40)', '2026-08-25 13:58:18'),
(19, 20, 'IN', 50, 'Initial stock intake from Excel Catalog (8ft JSW (0.45mm) C+ Sheet, Initial: 50)', '2026-08-25 13:58:18'),
(20, 21, 'IN', 60, 'Initial stock intake from Excel Catalog (10ft JSW (0.45mm) C+ Sheet, Initial: 60)', '2026-08-25 13:58:18'),
(21, 22, 'IN', 45, 'Initial stock intake from Excel Catalog (12ft JSW (0.45mm) C+ Sheet, Initial: 45)', '2026-08-25 13:58:18'),
(22, 23, 'IN', 40, 'Initial stock intake from Excel Catalog (8ft TATA Red (0.47mm) Profile Sheet, Initial: 40)', '2026-08-25 13:58:18'),
(23, 24, 'IN', 40, 'Initial stock intake from Excel Catalog (10ft TATA Red (0.47mm) Profile Sheet, Initial: 40)', '2026-08-25 13:58:18'),
(24, 25, 'IN', 20, 'Initial stock intake from Excel Catalog (8x4x16G [1.50mm] HR MS Sheet, Initial: 20)', '2026-08-25 13:58:18'),
(25, 26, 'IN', 18, 'Initial stock intake from Excel Catalog (8x4x14G [2.00mm] HR MS Sheet, Initial: 18)', '2026-08-25 13:58:18'),
(26, 27, 'IN', 15, 'Initial stock intake from Excel Catalog (8x4x10G [3.00mm] HR MS Sheet, Initial: 15)', '2026-08-25 13:58:18'),
(27, 28, 'IN', 16, 'Initial stock intake from Excel Catalog (8x4x2mm MS Chequered Plate, Initial: 16)', '2026-08-25 13:58:18'),
(28, 29, 'IN', 14, 'Initial stock intake from Excel Catalog (8x4x3mm MS Chequered Plate, Initial: 14)', '2026-08-25 13:58:18'),
(29, 30, 'IN', 30, 'Initial stock intake from Excel Catalog (8x4x24swg [0.60mm] Plain GI Sheet, Initial: 30)', '2026-08-25 13:58:18'),
(30, 31, 'IN', 25, 'Initial stock intake from Excel Catalog (8x4x20swg [1.00mm] Plain GI Sheet, Initial: 25)', '2026-08-25 13:58:18'),
(31, 32, 'IN', 60, 'Initial stock intake from Excel Catalog (12x5mm MS Flat (Length 6m), Initial: 60)', '2026-08-25 13:58:18'),
(32, 33, 'IN', 45, 'Initial stock intake from Excel Catalog (25x5mm MS Flat (Length 6m), Initial: 45)', '2026-08-25 13:58:18'),
(33, 34, 'IN', 35, 'Initial stock intake from Excel Catalog (50x6mm MS Heavy Flat (Length 6m), Initial: 35)', '2026-08-25 13:58:18'),
(34, 35, 'IN', 30, 'Initial stock intake from Excel Catalog (50x50x5mm MS Equal Angle (6m), Initial: 30)', '2026-08-25 13:58:18'),
(35, 36, 'IN', 25, 'Initial stock intake from Excel Catalog (75x40mm MS Structural Channel (6m), Initial: 25)', '2026-08-25 13:58:18'),
(36, 37, 'IN', 20, 'Initial stock intake from Excel Catalog (100x50mm MS Structural Channel (6m), Initial: 20)', '2026-08-25 13:58:18'),
(37, 38, 'IN', 500, 'Initial stock intake from Excel Catalog (10x75mm GI Anchor Fasteners, Initial: 500)', '2026-08-25 13:58:18'),
(38, 39, 'IN', 450, 'Initial stock intake from Excel Catalog (10x100mm GI Anchor Fasteners, Initial: 450)', '2026-08-25 13:58:18'),
(39, 40, 'IN', 300, 'Initial stock intake from Excel Catalog (12x75mm GI Anchor Fasteners, Initial: 300)', '2026-08-25 13:58:18'),
(40, 41, 'IN', 350, 'Initial stock intake from Excel Catalog (12x100mm GI Anchor Fasteners, Initial: 350)', '2026-08-25 13:58:18'),
(41, 42, 'IN', 40, 'Initial stock intake from Excel Catalog (8x4x6mm EcoPro Cement Board, Initial: 40)', '2026-08-25 13:58:18'),
(42, 43, 'IN', 35, 'Initial stock intake from Excel Catalog (8x4x8mm EcoPro Cement Board, Initial: 35)', '2026-08-25 13:58:18'),
(43, 44, 'IN', 25, 'Initial stock intake from Excel Catalog (8x4x10mm EcoPro Cement Board, Initial: 25)', '2026-08-25 13:58:18'),
(44, 45, 'IN', 20, 'Initial stock intake from Excel Catalog (8x4x12mm EcoPro Cement Board, Initial: 20)', '2026-08-25 13:58:18'),
(45, 46, 'IN', 60, 'Initial stock intake from Excel Catalog (6" x 10ft (8mm) Wooden Textured Plank, Initial: 60)', '2026-08-25 13:58:18'),
(46, 37, 'OUT', 20, 'Quotation QUO-1787668689 Finalized', '2026-08-25 14:38:09'),
(47, 33, 'OUT', 30, 'Quotation QUO-1787668689 Finalized', '2026-08-25 14:38:09'),
(48, 45, 'OUT', 10, 'Quotation QUO-1787668689 Finalized', '2026-08-25 14:38:09'),
(49, 37, 'IN', 200, 'Purchase Invoice #PINV-260825-326', '2026-08-25 14:49:55'),
(50, 3, 'IN', 5, 'Purchase Invoice #PINV-TEST-1787669419 - Test Entry', '2026-08-25 14:50:19'),
(51, 46, 'IN', 50, 'Purchase Invoice #PINV-260826-115', '2026-08-26 05:32:45'),
(52, 32, 'OUT', 20, 'Quotation QUO-1787723555 Finalized', '2026-08-26 05:52:35'),
(53, 33, 'OUT', 12, 'Quotation QUO-1787723555 Finalized', '2026-08-26 05:52:35'),
(54, 5, 'OUT', 52, 'Quotation QUO-1787723555 Finalized', '2026-08-26 05:52:35'),
(55, 19, 'OUT', 30, 'Quotation QUO-1787806941 Finalized', '2026-08-27 05:02:21'),
(56, 29, 'OUT', 10, 'Quotation QUO-1787806941 Finalized', '2026-08-27 05:02:21'),
(57, 11, 'OUT', 20, 'Quotation QUO-1787807495 Finalized', '2026-08-27 05:11:35'),
(58, 42, 'OUT', 30, 'Quotation QUO-1787807495 Finalized', '2026-08-27 05:11:35');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
