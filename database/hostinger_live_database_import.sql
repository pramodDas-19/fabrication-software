-- =========================================================
-- Hostinger Live MySQL Database Import (Ready to Import)
-- Project: Om Sai Steel & Fabrication Software
-- File: hostinger_live_database_import.sql
-- Status: Fully Verified (Schema + Invoices + Products with Stock)
-- Usage: Import via Hostinger hPanel > phpMyAdmin > your database > Import
-- =========================================================

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
START TRANSACTION;
SET time_zone = '+05:30';
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(50) DEFAULT 'admin',
  `status` VARCHAR(50) DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users` (1 rows)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'admin@example.com', '0192023a7bbd73250516f069df18b500', 'admin', '2026-07-23 05:16:01');

-- --------------------------------------------------------
-- Table structure for table `customers`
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

-- Dumping data for table `customers` (1 rows)
INSERT INTO `customers` (`id`, `name`, `phone`, `company`, `address`, `additional_info`, `created_at`, `contact_person`) VALUES
(2, 'Pramod Das', '08767049312', 'Cosmic Solutions', '38 1 Khairikhattem', '', '2026-08-25 14:34:56', 'Pramod Das');

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `categories` (13 rows)
INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(2, 'GI & MS Hollow Tubes', 'Square and rectangular structural hollow sections in Galvanized Iron and Mild Steel'),
(3, 'GI Round Pipes & Tubes', 'Galvanized round pipes for plumbing, scaffolding, boundary posts, and structure'),
(4, 'Roofing & Profile Sheets', 'Colour coated and bare profile sheets in Georoof, JSW, and TATA Bluescope'),
(5, 'MS & Plain/Chequered Plates', 'Hot Rolled sheets, MS Chequered floor plates, and Plain GI sheets'),
(6, 'Structural Steel Flats, Angles & Channels', 'Hot rolled structural shapes, MS flats, equal angles, and heavy channels'),
(7, 'Fabrication Hardware & Fasteners', 'Heavy anchor fasteners, self-drilling screws, bolts and installation accessories'),
(8, 'EcoPro Cement Fiber Boards & Planks', 'Fire-rated and water-resistant fiber cement boards and architectural wood planks'),
(9, 'Multiwall Polycarbonate & Butyl Tapes', 'Imported from Om Sai catalog'),
(10, 'Euro Guard Rainwater Gutters & Fittings', 'Imported from Om Sai catalog'),
(11, 'GI & PVC Chainlink Fencing', 'Imported from Om Sai catalog'),
(12, 'GI Welded Wire Mesh', 'Imported from Om Sai catalog'),
(13, 'Solid & Textured Polycarbonate Rolls', 'Imported from Om Sai catalog'),
(14, 'Retail Meter-Cut Materials & Red Rolls', 'Imported from Om Sai catalog');

-- --------------------------------------------------------
-- Table structure for table `category`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `category`;
CREATE TABLE IF NOT EXISTS `category` (
  `cid` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `subcategories`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `subcategories`;
CREATE TABLE IF NOT EXISTS `subcategories` (
  `subcategory_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT DEFAULT NULL,
  `subcategory_name` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `subcategories` (28 rows)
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
(14, 8, 'EcoPro Architectural Textured Planks', 'Wood-textured fiber cement siding planks for exterior cladding', '2026-08-25 13:57:53'),
(15, 9, 'Multiwall Polycarbonate Sheets (4ft & 7ft)', 'Multiwall Polycarbonate Sheets (4ft & 7ft)', '2026-10-14 15:47:01'),
(16, 9, 'Waterproof Butyl Sealing Tapes', 'Waterproof Butyl Sealing Tapes', '2026-10-14 15:47:01'),
(17, 10, 'Euro Guard 160mm Gutters & Pipes', 'Euro Guard 160mm Gutters & Pipes', '2026-10-14 15:47:01'),
(18, 10, 'Euro Guard Fittings, Drops & Jointers', 'Euro Guard Fittings, Drops & Jointers', '2026-10-14 15:47:01'),
(19, 11, 'GI Chainlink Fencing (15m Bundles)', 'GI Chainlink Fencing (15m Bundles)', '2026-10-14 15:47:01'),
(20, 11, 'Green PVC Coated Chainlink', 'Green PVC Coated Chainlink', '2026-10-14 15:47:01'),
(21, 12, 'GI Welded Mesh (15m Bundles)', 'GI Welded Mesh (15m Bundles)', '2026-10-14 15:47:01'),
(22, 12, 'GI Welded Mesh (Per Running Meter)', 'GI Welded Mesh (Per Running Meter)', '2026-10-14 15:47:01'),
(23, 13, '2mm Polycarbonate Rolls', '2mm Polycarbonate Rolls', '2026-10-14 15:47:01'),
(24, 13, '3mm Polycarbonate Rolls', '3mm Polycarbonate Rolls', '2026-10-14 15:47:01'),
(25, 14, 'Red Roll Water Barriers', 'Red Roll Water Barriers', '2026-10-14 15:47:01'),
(26, 14, 'Meter-Cut Wire Mesh', 'Meter-Cut Wire Mesh', '2026-10-14 15:47:01'),
(27, 6, 'MS Square Bars', 'MS Square Bars', '2026-10-14 16:18:48'),
(28, 4, 'Georoof Profile Sheets (0.35mm)', 'Georoof Profile Sheets (0.35mm)', '2026-10-14 16:18:48');

-- --------------------------------------------------------
-- Table structure for table `products`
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

-- Dumping data for table `products` (579 rows)
INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `calculation_mode`, `brand_name`, `quantity`, `weight`, `rate`, `image`, `created_at`, `location_code`, `subcategory_id`, `quality_grade`, `standard_size`, `specifications`, `colour`, `base_price`, `price_unit`, `description`, `ordering_instructions`, `delivery_instructions`, `zone`, `size`) VALUES
(3, 2, '20x20x1.40mm GI Square Tube', 'per_piece', 'Standard GI', 50, '5.0 kg', 780, NULL, '2026-08-25 13:58:17', 'C2', 1, 'Commercial Grade A', '20x20mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 2, '20x20x1.60mm GI Square Tube', 'per_piece', 'Standard GI', 38, '5.8 kg', 498, NULL, '2026-08-25 13:58:17', 'A1', 1, 'Commercial Grade A', '20x20mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 2, '25x25x1.60mm GI Square Tube', 'per_piece', 'Standard GI', 50, '7.2 kg', 620, NULL, '2026-08-25 13:58:17', 'A1', 1, 'Commercial Grade A', '25x25mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 2, '40x40x2.00mm GI Square Tube', 'per_piece', 'Standard GI', 28, '14.5 kg', 1245, NULL, '2026-08-25 13:58:17', 'A2', 1, 'Heavy Structural Grade', '40x40mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 2, '50x50x2.00mm GI Square Tube', 'per_piece', 'Standard GI', 22, '18.2 kg', 1565, NULL, '2026-08-25 13:58:17', 'A2', 1, 'Heavy Structural Grade', '50x50mm', 'IS 4923 / YST 210, 6 Meter standard length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 2, '40x20x1.60mm GI Rectangular Tube', 'per_piece', 'Standard GI', 30, '8.8 kg', 755, NULL, '2026-08-25 13:58:18', 'A2', 2, 'Commercial Grade A', '40x20mm', '6.0 Meter Standard Pipe', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 2, '50x25x2.00mm GI Rectangular Tube', 'per_piece', 'Standard GI', 25, '13.5 kg', 1160, NULL, '2026-08-25 13:58:18', 'A2', 2, 'Heavy Structural Grade', '50x25mm', '6.0 Meter Standard Pipe', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 3, '15mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 60, '5.2 kg', 480, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '15mm (1/2")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 3, '15mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 40, '6.4 kg', 580, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '15mm (1/2")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 3, '25mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 48, '8.5 kg', 760, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '25mm (1")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 3, '32mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 35, '12.0 kg', 1050, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '32mm (1.25")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 3, '40mm Lloyd GI Pipe (2.00mm)', 'per_piece', 'Lloyd', 30, '14.8 kg', 1280, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Premium Galvanized', '40mm (1.5")', 'IS 1239 Heavy Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 3, '50mm Laxmi GI Pipe (1.60mm)', 'per_piece', 'Laxmi', 26, '18.5 kg', 1620, NULL, '2026-08-25 13:58:18', 'A3', 3, 'Standard Galvanized', '50mm (2")', 'IS 1239 Medium Class, 6m length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(16, 4, '8ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 75, '7.8 kg', 152, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '8 Feet (2.44m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, 152, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 4, '10ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 80, '9.8 kg', 152, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '10 Feet (3.05m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, 152, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 4, '12ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 65, '11.7 kg', 152, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '12 Feet (3.66m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, 152, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 4, '14ft Georoof Sheet (0.45mm)', 'per_foot', 'Georoof', 40, '13.7 kg', 152, NULL, '2026-08-25 13:58:18', 'B1', 4, '0.45mm Premium Grade', '14 Feet (4.27m)', 'High Tensile AZ150 Galvalume 550 MPA', NULL, 152, NULL, NULL, NULL, NULL, NULL, NULL),
(20, 4, '8ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 50, '8.2 kg', 172, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '8 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, 172, NULL, NULL, NULL, NULL, NULL, NULL),
(21, 4, '10ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 60, '10.2 kg', 172, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '10 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, 172, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 4, '12ft JSW (0.45mm) C+ Sheet', 'per_foot', 'JSW Colouron+', 45, '12.3 kg', 172, NULL, '2026-08-25 13:58:18', 'B2', 5, '0.45mm C+ Grade', '12 Feet', 'AZ150 Colour Coated with Anti-Corrosion Primer', NULL, 172, NULL, NULL, NULL, NULL, NULL, NULL),
(23, 4, '8ft TATA Red (0.47mm) Profile Sheet', 'per_foot', 'TATA Bluescope', 40, '8.6 kg', 175, NULL, '2026-08-25 13:58:18', 'B2', 6, '0.47mm Heavy Grade', '8 Feet', 'Colorbond XRW Steel, Terracotta Red Finish', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(24, 4, '10ft TATA Red (0.47mm) Profile Sheet', 'per_foot', 'TATA Bluescope', 40, '10.8 kg', 175, NULL, '2026-08-25 13:58:18', 'B2', 6, '0.47mm Heavy Grade', '10 Feet', 'Colorbond XRW Steel, Terracotta Red Finish', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(25, 5, '8x4x16G [1.50mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 20, '35.0 kg', 2730, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 5, '8x4x14G [2.00mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 18, '46.5 kg', 3627, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(27, 5, '8x4x10G [3.00mm] HR MS Sheet', 'per_piece', 'SAIL / TATA', 15, '70.0 kg', 5460, NULL, '2026-08-25 13:58:18', 'C1', 7, 'Prime Quality', '8x4 Feet (2440x1220mm)', 'IS 2062 Grade E250 Hot Rolled Mild Steel', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(28, 5, '8x4x2mm MS Chequered Plate', 'per_piece', 'Structural MS', 16, '48.0 kg', 3936, NULL, '2026-08-25 13:58:18', 'C2', 8, 'Standard Industrial', '8x4 Feet', 'Anti-Skid Raised Teardrop Pattern', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(29, 5, '8x4x3mm MS Chequered Plate', 'per_piece', 'Structural MS', 14, '72.0 kg', 5904, NULL, '2026-08-25 13:58:18', 'C2', 8, 'Standard Industrial', '8x4 Feet', 'Anti-Skid Raised Teardrop Pattern', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(30, 5, '8x4x24swg [0.60mm] Plain GI Sheet', 'per_piece', 'JSW / National', 30, '14.5 kg', 1334, NULL, '2026-08-25 13:58:18', 'C3', 9, 'Commercial GI', '8x4 Feet', '120 GSM Zinc Coating, Zero Spangle', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(31, 5, '8x4x20swg [1.00mm] Plain GI Sheet', 'per_piece', 'JSW / National', 25, '24.0 kg', 2208, NULL, '2026-08-25 13:58:18', 'C3', 9, 'Commercial GI', '8x4 Feet', '120 GSM Zinc Coating, Zero Spangle', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(32, 6, '12x5mm MS Flat (Length 6m)', 'per_meter', 'Standard Steel', 40, '2.8 kg', 78, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Commercial Structural', '12x5mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(33, 6, '25x5mm MS Flat (Length 6m)', 'per_meter', 'Standard Steel', 3, '5.9 kg', 155, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Commercial Structural', '25x5mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(34, 6, '50x6mm MS Heavy Flat (Length 6m)', 'per_meter', 'Standard Steel', 35, '14.1 kg', 320, NULL, '2026-08-25 13:58:18', 'B3', 10, 'Heavy Structural', '50x6mm', 'IS 2062 Grade E250, 6m Standard Running Length', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(35, 6, '50x50x5mm MS Equal Angle (6m)', 'per_meter', 'Jindal / SAIL', 30, '22.8 kg', 310, NULL, '2026-08-25 13:58:18', 'B3', 11, 'Structural Grade', '50x50x5mm', 'IS 2062 Grade E250, 6m Length (3.8 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(36, 6, '75x40mm MS Structural Channel (6m)', 'per_meter', 'Tata Structura / SAIL', 25, '42.6 kg', 580, NULL, '2026-08-25 13:58:18', 'B3', 11, 'Structural Grade', '75x40mm (ISMC 75)', 'IS 2062 Grade E250, 6m Length (7.1 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(37, 6, '100x50mm MS Structural Channel (6m)', 'per_meter', 'Tata Structura / SAIL', 198, '57.0 kg', 780, NULL, '2026-08-25 13:58:18', 'C2', 11, 'Heavy Structural Grade', '100x50mm (ISMC 100)', 'IS 2062 Grade E250, 6m Length (9.5 kg/m)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(38, 7, '10x75mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 500, '0.08 kg', 18, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '10x75mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(39, 7, '10x100mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 450, '0.10 kg', 22, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '10x100mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(40, 7, '12x75mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 300, '0.12 kg', 28, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '12x75mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(41, 7, '12x100mm GI Anchor Fasteners', 'per_piece', 'Industrial GI', 350, '0.15 kg', 34, NULL, '2026-08-25 13:58:18', 'C1', 12, 'Grade 8.8', '12x100mm', 'Zinc Plated High Tensile Expansion Anchor', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(42, 8, '8x4x6mm EcoPro Cement Board', 'per_piece', 'EcoPro', 40, '25.0 kg', 850, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'High Density Autoclaved Fiber Cement Board, 6mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(43, 8, '8x4x8mm EcoPro Cement Board', 'per_piece', 'EcoPro', 35, '33.0 kg', 1120, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'High Density Autoclaved Fiber Cement Board, 8mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(44, 8, '8x4x10mm EcoPro Cement Board', 'per_piece', 'EcoPro', 25, '42.0 kg', 1380, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Exterior Grade', '8x4 Feet (2440x1220mm)', 'Heavy Duty Partition Cement Board, 10mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(45, 8, '8x4x12mm EcoPro Cement Board', 'per_piece', 'EcoPro', 10, '50.0 kg', 1650, NULL, '2026-08-25 13:58:18', 'C2', 13, 'Heavy Load Grade', '8x4 Feet (2440x1220mm)', 'Heavy Duty Partition Cement Board, 12mm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(46, 8, '6" x 10ft (8mm) Wooden Textured Plank', 'per_piece', 'EcoPro', 110, '6.5 kg', 320, NULL, '2026-08-25 13:58:18', 'C2', 14, 'Architectural Cladding Grade', '150mm x 3050mm (8mm)', 'Cedar Wood Textured Autoclaved Siding Plank', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(48, 6, '10x5 Flat length', 'weight_x_cost', 'Standard', 50, 2.00, 78, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 78, 'per_kg', NULL, NULL, NULL, NULL, '10x5'),
(49, 6, '12x5 Flat length', 'weight_x_cost', 'Standard', 50, 2.30, 78, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 78, 'per_kg', NULL, NULL, NULL, NULL, '12x5'),
(50, 6, '18x4 Flat  length', 'weight_x_cost', 'Standard', 50, 4.20, 76, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 76, 'per_kg', NULL, NULL, NULL, NULL, '18x4'),
(51, 6, '20x3 Flat  length', 'weight_x_cost', 'Standard', 50, 4.20, 76, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 76, 'per_kg', NULL, NULL, NULL, NULL, '20x3'),
(52, 6, '25x3 Flat  length', 'weight_x_cost', 'Standard', 50, 4.70, 76, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 76, 'per_kg', NULL, NULL, NULL, NULL, '25x3'),
(53, 6, '20x5 Flat length', 'weight_x_cost', 'Standard', 50, 5.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '20x5'),
(54, 6, '20x6 Flat length', 'weight_x_cost', 'Standard', 50, 5.80, 74, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 74, 'per_kg', NULL, NULL, NULL, NULL, '20x6'),
(55, 6, '25x5 Flat length', 'weight_x_cost', 'Standard', 50, 6.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '25x5'),
(56, 6, '25x6 Flat length', 'weight_x_cost', 'Standard', 50, 7.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '25x6'),
(57, 6, '25x8 Flat  length', 'weight_x_cost', 'Standard', 50, 10.40, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '25x8'),
(58, 6, '25x10 Flat length', 'weight_x_cost', 'Standard', 50, 12.44, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '25x10'),
(59, 6, '30x3 Flat length', 'weight_x_cost', 'Standard', 50, 4.60, 76, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 76, 'per_kg', NULL, NULL, NULL, NULL, '30x3'),
(60, 6, '30x5 Flat length', 'weight_x_cost', 'Standard', 50, 7.60, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '30x5'),
(61, 6, '30x6 Flat length', 'weight_x_cost', 'Standard', 50, 9.20, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '30x6'),
(62, 6, '30x8 Flat length', 'weight_x_cost', 'Standard', 50, 12.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '30x8'),
(63, 6, '40x3 Flat length', 'weight_x_cost', 'Standard', 50, 5.90, 78, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 78, 'per_kg', NULL, NULL, NULL, NULL, '40x3'),
(64, 6, '40x5 Flat length', 'weight_x_cost', 'Standard', 50, 9.50, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '40x5'),
(65, 6, '40x6 Flat length', 'weight_x_cost', 'Standard', 50, 11.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '40x6'),
(66, 6, '40x8 Flat length', 'weight_x_cost', 'Standard', 50, 16.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '40x8'),
(67, 6, '40x10 Flat length', 'weight_x_cost', 'Standard', 50, 18.90, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '40x10'),
(68, 6, '50x3 Flatlength', 'weight_x_cost', 'Standard', 50, 7.20, 78, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 78, 'per_kg', NULL, NULL, NULL, NULL, '50x3'),
(69, 6, '50x5 Flatlength', 'weight_x_cost', 'Standard', 50, 12.44, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '50x5'),
(70, 6, '50x6 Flatlength', 'weight_x_cost', 'Standard', 50, 14.60, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '50x6'),
(71, 6, '50x8 Flatlength', 'weight_x_cost', 'Standard', 50, 19.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '50x8'),
(72, 6, '50x10 Flatlength', 'weight_x_cost', 'Standard', 50, 23.50, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '50x10'),
(73, 6, '65X6 Flat length', 'weight_x_cost', 'Standard', 50, 19.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '65X6'),
(74, 6, '65x8 flat length', 'weight_x_cost', 'Standard', 50, 25.20, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '65x8'),
(75, 6, '65x10 Flat length', 'weight_x_cost', 'Standard', 50, 31.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '65x10'),
(76, 6, '75x6 Flat length', 'weight_x_cost', 'Standard', 50, 22.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '75x6'),
(77, 6, '75x8 Flat length', 'weight_x_cost', 'Standard', 50, 28.40, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '75x8'),
(78, 6, '75x10 Flat length', 'weight_x_cost', 'Standard', 50, 35.80, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '75x10'),
(79, 6, '100x6 Flat length', 'weight_x_cost', 'Standard', 50, 28.50, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '100x6'),
(80, 6, '100x8 Flat length', 'weight_x_cost', 'Standard', 50, 37.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '100x8'),
(81, 6, '100x10 Flat length', 'weight_x_cost', 'Standard', 50, 47.80, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '100x10'),
(82, 6, '125x8mm flat', 'weight_x_cost', 'Standard', 50, 222.00, 21.41, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 21.41, 'per_kg', NULL, NULL, NULL, NULL, '125x8mm'),
(83, 6, '150x10mm flat', 'weight_x_cost', 'Standard', 50, 17.91, 211, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 211, 'per_kg', NULL, NULL, NULL, NULL, '150x10mm'),
(84, 6, '250x8mm flat', 'weight_x_cost', 'Standard', 50, 211.00, 21.81, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 21.81, 'per_kg', NULL, NULL, NULL, NULL, '250x8mm'),
(85, 6, '300x10mm flat', 'weight_x_cost', 'Standard', 50, 1010.00, 91, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 10, NULL, '20 Feet', NULL, NULL, 91, 'per_kg', NULL, NULL, NULL, NULL, '300x10mm'),
(86, 6, '10x10 Sq Bar', 'weight_x_cost', 'Standard', 50, 4.40, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 27, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '10x10 Sq'),
(87, 6, '12x12 Sq Bar', 'weight_x_cost', 'Standard', 50, 6.00, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 27, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '12x12 Sq'),
(88, 6, '16x16 Sq Bar', 'weight_x_cost', 'Standard', 50, 12.44, 73, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 27, NULL, '20 Feet', NULL, NULL, 73, 'per_kg', NULL, NULL, NULL, NULL, '16x16 Sq'),
(89, 9, '2inch waterproof Butyl Tape', 'per_piece', 'Zemboo', 50, '', 900, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 900, 'per_piece', NULL, NULL, NULL, NULL, '2inch waterproof Butyl Tape'),
(90, 9, '4inch waterproof Butyl Tape', 'per_piece', 'Zemboo', 50, '', 1600, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 1600, 'per_piece', NULL, NULL, NULL, NULL, '4inch waterproof Butyl Tape'),
(91, 9, '8 inch waterproof Butyl Tape', 'per_piece', 'Zemboo', 50, '', 2800, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 2800, 'per_piece', NULL, NULL, NULL, NULL, '8 inch waterproof Butyl Tape'),
(92, 9, '12inch waterproof Butyl Tape', 'per_piece', 'Zemboo', 50, '', 3900, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 3900, 'per_piece', NULL, NULL, NULL, NULL, '12inch waterproof Butyl Tape'),
(93, 9, '4inch waterproof Flashing Tape', 'per_piece', 'Zemboo', 50, '', 900, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 900, 'per_piece', NULL, NULL, NULL, NULL, '4inch waterproof Flashing Tape'),
(94, 9, '8inch waterproof Flashing Tape', 'per_piece', 'Zemboo', 50, '', 1700, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 1700, 'per_piece', NULL, NULL, NULL, NULL, '8inch waterproof Flashing Tape'),
(95, 9, '12inch waterproof Flashing Tape', 'per_piece', 'Zemboo', 50, '', 2400, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 16, NULL, '10m Roll', NULL, NULL, 2400, 'per_piece', NULL, NULL, NULL, NULL, '12inch waterproof Flashing Tape'),
(96, 9, '50mm kbh 1mmx7mtrs', 'per_bundle', 'Zemboo', 50, '', 750, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 15, NULL, '11.5m Roll', NULL, NULL, 750, 'per_bundle', NULL, NULL, NULL, NULL, '50mm kbh 1mmx7mtrs'),
(97, 4, '8ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '8ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(98, 4, '10ft. Georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '10ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(99, 4, '12ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '12ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(100, 4, '14ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '14ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(101, 4, '16ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '16ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '16ft'),
(102, 4, '18ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '18ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '18ft'),
(103, 4, '20ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '20ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '20ft'),
(104, 4, '22ft georoof', 'per_foot', 'Georoof', 50, '', 152, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 4, NULL, '22ft', NULL, NULL, 152, 'per_foot', NULL, NULL, NULL, NULL, '22ft'),
(105, 4, '8ft georoof liner seet white', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '8ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(106, 4, '10ft. Georoof liner seet white', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '10ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(107, 4, '12ft georoof liner seet white', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '12ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(108, 4, '14ft georoof liner seet white', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '14ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(109, 4, '8ft georoof liner seet grey', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '8ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(110, 4, '10ft. Georoof liner seet grey', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '10ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(111, 4, '12ft georoof liner seet grey', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '12ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(112, 4, '14ft georoof liner seet grey', 'per_foot', 'Georoof', 50, '', 130, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '14ft', NULL, NULL, 130, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(113, 4, '6ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '6ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '6ft'),
(114, 4, '8ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '8ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(115, 4, '10ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '10ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(116, 4, '12ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '12ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(117, 4, '14ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '14ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(118, 4, '16ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '16ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '16ft'),
(119, 4, '18ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '18ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '18ft'),
(120, 4, '20ft JSW(0.45)C+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '20ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '20ft'),
(121, 4, '22ft jsw (0.45)c+', 'per_foot', 'Georoof', 50, '', 172, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 28, NULL, '22ft', NULL, NULL, 172, 'per_foot', NULL, NULL, NULL, NULL, '22ft'),
(122, 4, '8ft TATA Blue(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '8ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(123, 4, '10ft TATA Blue(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '10ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(124, 4, '12ft TATA Blue(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '12ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(125, 4, '14ft TATA Blue(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '14ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(126, 4, '8ft TATA Green(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '8047ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '8047ft'),
(127, 4, '10ft TATA Green(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '10047ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '10047ft'),
(128, 4, '12ft TATA Green(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '12047ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '12047ft'),
(129, 4, '14ft TATA Green(0.47)', 'per_foot', 'Georoof', 50, '', 183, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '14047ft', NULL, NULL, 183, 'per_foot', NULL, NULL, NULL, NULL, '14047ft'),
(130, 4, '8ft TATA TILE', 'per_foot', 'Georoof', 50, '', 240, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '8ft', NULL, NULL, 240, 'per_foot', NULL, NULL, NULL, NULL, '8ft'),
(131, 4, '10ft TATA TILE', 'per_foot', 'Georoof', 50, '', 240, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '10ft', NULL, NULL, 240, 'per_foot', NULL, NULL, NULL, NULL, '10ft'),
(132, 4, '12ft TATA TILE', 'per_foot', 'Georoof', 50, '', 240, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '12ft', NULL, NULL, 240, 'per_foot', NULL, NULL, NULL, NULL, '12ft'),
(133, 4, '14ft TATA TILE', 'per_foot', 'Georoof', 50, '', 240, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, '14ft', NULL, NULL, 240, 'per_foot', NULL, NULL, NULL, NULL, '14ft'),
(134, 4, '6.4ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 6.4, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 6.4),
(135, 4, '8ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 8.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 8.0),
(136, 4, '10ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 10.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 10.0),
(137, 4, '12.25ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 12.25, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 12.25),
(138, 4, '14.4ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 14.4, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 14.4),
(139, 4, '16ft Bamboo UPVC Red', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 16.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 16.0),
(140, 4, '6.4ft Bamboo UPVC Coffee brown', 'per_foot', 'Georoof', 50, '', 165, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 6.4, NULL, NULL, 165, 'per_foot', NULL, NULL, NULL, NULL, 6.4),
(141, 4, '8ft Bamboo UPVC Coffee brown', 'per_foot', 'Georoof', 50, '', 165, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 8.0, NULL, NULL, 165, 'per_foot', NULL, NULL, NULL, NULL, 8.0),
(142, 4, '10ft Bamboo UPVC Coffee brown', 'per_foot', 'Georoof', 50, '', 165, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 10.0, NULL, NULL, 165, 'per_foot', NULL, NULL, NULL, NULL, 10.0),
(143, 4, '12.25ft Bamboo UPVC Coffee brown', 'per_foot', 'Georoof', 50, '', 165, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 12.25, NULL, NULL, 165, 'per_foot', NULL, NULL, NULL, NULL, 12.25),
(144, 4, '6.4ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 6.4, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 6.4),
(145, 4, '8ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 8.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 8.0),
(146, 4, '10ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 10.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 10.0),
(147, 4, '12.25ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 12.25, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 12.25),
(148, 4, '14.4ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 14.4, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 14.4),
(149, 4, '16ft Bamboo UPVC grey', 'per_foot', 'Georoof', 50, '', 160, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 6, NULL, 16.0, NULL, NULL, 160, 'per_foot', NULL, NULL, NULL, NULL, 16.0),
(150, 2, '20x20x1.40GI', 'weight_x_cost', 'GI', 50, 5.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x1.40'),
(151, 2, '20x20x1.60GI', 'weight_x_cost', 'GI', 50, 5.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x1.60'),
(152, 2, '20x20x1.80GI', 'weight_x_cost', 'GI', 50, 6.50, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x1.80'),
(153, 2, '20x20x2.00GI', 'weight_x_cost', 'GI', 50, 7.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x2.00'),
(154, 2, '25x25x1.40GI', 'weight_x_cost', 'GI', 50, 6.50, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '25x25x1.40'),
(155, 2, '25x25x1.60GI', 'weight_x_cost', 'GI', 50, 7.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '25x25x1.60'),
(156, 2, '25x25x1.80GI', 'weight_x_cost', 'GI', 50, 8.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '25x25x1.80'),
(157, 2, '25x25x2.00GI', 'weight_x_cost', 'GI', 50, 8.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '25x25x2.00'),
(158, 2, '30x30x1.40GI', 'weight_x_cost', 'GI', 50, 7.90, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '30x30x1.40'),
(159, 2, '30x30x1.60GI', 'weight_x_cost', 'GI', 50, 8.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '30x30x1.60'),
(160, 2, '30x30x1.80GI', 'weight_x_cost', 'GI', 50, 9.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '30x30x1.80'),
(161, 2, '30x30x2.00GI', 'weight_x_cost', 'GI', 50, 11.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '30x30x2.00'),
(162, 2, '38x38x1.40GI', 'weight_x_cost', 'GI', 50, 9.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '38x38x1.40'),
(163, 2, '38x38x1.60GI', 'weight_x_cost', 'GI', 50, 11.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '38x38x1.60'),
(164, 2, '38x38x1.80GI', 'weight_x_cost', 'GI', 50, 12.20, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '38x38x1.80'),
(165, 2, '38x38x2.00GI', 'weight_x_cost', 'GI', 50, 13.20, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '38x38x2.00'),
(166, 2, '50x50x1.40GI', 'weight_x_cost', 'GI', 50, 13.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '50x50x1.40'),
(167, 2, '50x50x1.60GI', 'weight_x_cost', 'GI', 50, 14.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '50x50x1.60'),
(168, 2, '50x50x1.80GI', 'weight_x_cost', 'GI', 50, 16.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '50x50x1.80'),
(169, 2, '50x50x2.00GI', 'weight_x_cost', 'GI', 50, 18.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '50x50x2.00'),
(170, 2, '50x50x2.50GI', 'weight_x_cost', 'GI', 50, 23.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '50x50x2.50'),
(171, 2, '75x75x1.60GI', 'weight_x_cost', 'GI', 50, 23.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '75x75x1.60'),
(172, 2, '75x75x1.80GI', 'weight_x_cost', 'GI', 50, 25.20, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '75x75x1.80'),
(173, 2, '72x72x2.00GI', 'weight_x_cost', 'GI', 50, 27.20, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '72x72x2.00'),
(174, 2, '100x100x2.00GI', 'weight_x_cost', 'GI', 50, 38.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '100x100x2.00'),
(175, 2, '40x20x1.40GI', 'weight_x_cost', 'GI', 50, 7.90, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '40x20x1.40'),
(176, 2, '40x20x1.60GI', 'weight_x_cost', 'GI', 50, 8.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '40x20x1.60'),
(177, 2, '40x20x1.80GI', 'weight_x_cost', 'GI', 50, 9.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '40x20x1.80'),
(178, 2, '40x20x2.00GI', 'weight_x_cost', 'GI', 50, 11.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '40x20x2.00'),
(179, 2, '50x25x1.40GI', 'weight_x_cost', 'GI', 50, 9.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '50x25x1.40'),
(180, 2, '50x25x1.60GI', 'weight_x_cost', 'GI', 50, 11.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '50x25x1.60'),
(181, 2, '50x25x1.80GI', 'weight_x_cost', 'GI', 50, 12.20, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '50x25x1.80'),
(182, 2, '50x25x2.00GI', 'weight_x_cost', 'GI', 50, 13.60, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '50x25x2.00'),
(183, 2, '60x40x1.40GI', 'weight_x_cost', 'GI', 50, 13.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '60x40x1.40'),
(184, 2, '60x40x1.60GI', 'weight_x_cost', 'GI', 50, 14.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '60x40x1.60'),
(185, 2, '60x40x1.80GI', 'weight_x_cost', 'GI', 50, 16.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '60x40x1.80'),
(186, 2, '60x40x2.00GI', 'weight_x_cost', 'GI', 50, 18.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '60x40x2.00'),
(187, 2, '60x40x2.50GI', 'weight_x_cost', 'GI', 50, 23.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '60x40x2.50'),
(188, 2, '80x40x1.40GI', 'weight_x_cost', 'GI', 50, 15.80, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '80x40x1.40'),
(189, 2, '80x40x1.60GI', 'weight_x_cost', 'GI', 50, 18.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '80x40x1.60'),
(190, 2, '80x40x1.80GI', 'weight_x_cost', 'GI', 50, 20.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '80x40x1.80'),
(191, 2, '80x40x2.00GI', 'weight_x_cost', 'GI', 50, 22.40, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '80x40x2.00'),
(192, 2, '100x50x1.60GI', 'weight_x_cost', 'GI', 50, 23.00, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '100x50x1.60'),
(193, 2, '100x50x1.80GI', 'weight_x_cost', 'GI', 50, 25.20, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '100x50x1.80'),
(194, 2, '100x50x2.0GI', 'weight_x_cost', 'GI', 50, 27.20, 88, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '100x50x2.0'),
(195, 2, '20x20x.8GI', 'weight_x_cost', 'GI', 50, 3.00, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 2, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x.8'),
(196, 2, '20x20x1.00GI', 'weight_x_cost', 'GI', 50, 3.60, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 2, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x1.00'),
(197, 2, '20x20x1.20GI', 'weight_x_cost', 'GI', 50, 4.40, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 2, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '20x20x1.20'),
(198, 2, '40x20x1.20GI', 'weight_x_cost', 'GI', 50, 6.80, 86, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 2, NULL, '20 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '40x20x1.20'),
(199, 2, '40x20x1.60MS', 'weight_x_cost', 'MS', 50, 8.80, 83, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 1, NULL, '20 Feet', NULL, NULL, 83, 'per_kg', NULL, NULL, NULL, NULL, '40x20x1.60'),
(200, 3, '15 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '5.0 kg', 550, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '15 Lxmi(1.60mm)'),
(201, 3, '15 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '6.8 kg', 748, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '15 Lloyd(2.00mm)'),
(202, 3, '15mm Gi 1.6mmA', 'per_piece', 'Standard', 50, '', 680, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 680, 'per_piece', NULL, NULL, NULL, NULL, '15mm Gi 1.6mm'),
(203, 3, '15mm GI 2mm A', 'per_piece', 'Standard', 50, '', 830, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 830, 'per_piece', NULL, NULL, NULL, NULL, '15mm GI 2mm'),
(204, 3, '20 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '5.8 kg', 638, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '20 Lxmi(1.60mm)'),
(205, 3, '20 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '7.6 kg', 836, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '20 Lloyd(2.00mm)'),
(206, 3, '25 (1.40mm)', 'weight_x_cost', 'Standard', 50, '6.8 kg', 748, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '25 (1.40mm)'),
(207, 3, '25 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '7.8 kg', 850.2, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '25 Lxmi(1.60mm)'),
(208, 3, '25 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '9.8 kg', 1068.2, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '25 Lloyd(2.00mm)'),
(209, 3, '32 Laxmi(1.40mm)', 'weight_x_cost', 'Laxmi', 50, '8.9 kg', 979, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '32 Lxmi(1.40mm)'),
(210, 3, '32 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '9.8 kg', 1068.2, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '32 Lxmi(1.60mm)'),
(211, 3, '32 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '12.2 kg', 1329.8, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '32 Lloyd(2.00mm)'),
(212, 3, '40(1.40mm)', 'weight_x_cost', 'Standard', 50, '10.2 kg', 1122, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '40(1.40mm)'),
(213, 3, '40 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '11.2 kg', 1220.8, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '40 Lxmi(1.60mm)'),
(214, 3, '40Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '14.0 kg', 1526, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '40Lloyd(2.00mm)'),
(215, 3, '50 Laxmi(1.40mm)', 'weight_x_cost', 'Laxmi', 50, '11.8 kg', 1298, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '50 Lxmi(1.40mm)'),
(216, 3, '50 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '14.6 kg', 1591.4, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '50 Lxmi(1.60mm)'),
(217, 3, '50 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '18.2 kg', 1983.8, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '50 Lloyd(2.00mm)'),
(218, 3, '65 Laxmi(1.60mm)', 'weight_x_cost', 'Laxmi', 50, '18.2 kg', 2002, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 110, 'per_kg', NULL, NULL, NULL, NULL, '65 Lxmi(1.60mm)'),
(219, 3, '65 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '23.2 kg', 2528.8, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '65 Lloyd(2.00mm)'),
(220, 3, '80 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '27.2 kg', 2964.8, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '80 Lloyd(2.00mm)'),
(221, 3, '100 Lloyd(2.00mm)', 'weight_x_cost', 'Lloyd', 50, '37.0 kg', 4033, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 109, 'per_kg', NULL, NULL, NULL, NULL, '100 Lloyd(2.00mm)'),
(222, 3, '125mm 2mm', 'weight_x_cost', 'Standard', 50, '42.8 kg', 4922, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '125mm 2mm'),
(223, 3, '125mm 3mm', 'weight_x_cost', 'Standard', 10, '59 kg', 6785, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '125mm 3mm'),
(224, 3, '150mm 2mm', 'weight_x_cost', 'Standard', 17, '49.8 kg', 5727, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '150mm 2mm'),
(225, 3, '15 B Class(3.20mm)', 'per_piece', 'Standard', 28, '', 900, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 1080, 'per_piece', NULL, NULL, NULL, NULL, '15lss(3.20mm)'),
(226, 3, '20 B Class(3.20mm)', 'per_piece', 'Standard', 28, '', 1140, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 1280, 'per_piece', NULL, NULL, NULL, NULL, '20lss(3.20mm)'),
(227, 3, '25 B Class(3.20mm)', 'per_piece', 'Standard', 5, '', 1550, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 1740, 'per_piece', NULL, NULL, NULL, NULL, '25lss(3.20mm)'),
(228, 3, '32 B Class(3.20mm)', 'per_piece', 'Standard', 10, '', 1960, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 2200, 'per_piece', NULL, NULL, NULL, NULL, '32lss(3.20mm)'),
(229, 3, '40 B Class(3.20mm)', 'per_piece', 'Standard', 19, '', 2250, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 2500, 'per_piece', NULL, NULL, NULL, NULL, '40lss(3.20mm)'),
(230, 3, '50 B Class(3.20mm)', 'per_piece', 'Standard', 26, '', 3140, NULL, '2026-10-14 16:18:48', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 3500, 'per_piece', NULL, NULL, NULL, NULL, '50lss(3.20mm)'),
(231, 3, '65 B Class(3.20mm)', 'per_piece', 'Standard', 16, '', 3980, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 4530, 'per_piece', NULL, NULL, NULL, NULL, '65lss(3.20mm)'),
(232, 3, '80 B Class(3.20mm)', 'per_piece', 'Standard', 11, '', 5090, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 5780, 'per_piece', NULL, NULL, NULL, NULL, '80lss(3.20mm)'),
(233, 3, '100 B Class(3.20mm)', 'per_piece', 'Standard', 7, '', 7100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 8100, 'per_piece', NULL, NULL, NULL, NULL, '100lss(3.20mm)'),
(234, 3, '125 B Class(3.20mm)', 'per_piece', 'Standard', 50, '', 9600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 10890, 'per_piece', NULL, NULL, NULL, NULL, '125lss(3.20mm)'),
(235, 3, '150 B Class(3.20mm)', 'per_piece', 'Standard', 5, '', 11180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 12800, 'per_piece', NULL, NULL, NULL, NULL, '150lss(3.20mm)'),
(236, 3, '15 C Class(5.00mm)', 'per_piece', 'Standard', 12, '', 1080, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 1180, 'per_piece', NULL, NULL, NULL, NULL, '15lss(5.00mm)'),
(237, 3, '20 C Class(5.00mm) jindal', 'per_piece', 'Standard', 15, '', 1590, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 1890, 'per_piece', NULL, NULL, NULL, NULL, '20lss(5.00mm) jindl'),
(238, 3, '25 C Class(5.00mm)', 'per_piece', 'Standard', 15, '', 1820, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 2060, 'per_piece', NULL, NULL, NULL, NULL, '25lss(5.00mm)'),
(239, 3, '32 C Class(5.00mm)', 'per_piece', 'Standard', 10, '', 2320, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 2600, 'per_piece', NULL, NULL, NULL, NULL, '32lss(5.00mm)'),
(240, 3, '40 C Class(5.00mm)', 'per_piece', 'Standard', 17, '', 2680, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 2990, 'per_piece', NULL, NULL, NULL, NULL, '40lss(5.00mm)'),
(241, 3, '50 C Class(5.00mm)', 'per_piece', 'Standard', 12, '', 3730, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 4180, 'per_piece', NULL, NULL, NULL, NULL, '50lss(5.00mm)'),
(242, 3, '65 C Class(5.00mm)', 'per_piece', 'Standard', 15, '', 4780, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 5400, 'per_piece', NULL, NULL, NULL, NULL, '65lss(5.00mm)'),
(243, 3, '80 C Class(5.00mm)', 'per_piece', 'Standard', 2, '', 5880, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 6600, 'per_piece', NULL, NULL, NULL, NULL, '80lss(5.00mm)'),
(244, 3, '100 C Class(5.00mm)', 'per_piece', 'Standard', 8, '', 8300, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 9600, 'per_piece', NULL, NULL, NULL, NULL, '100lss(5.00mm)'),
(245, 3, '125 C Class(5.00mm)', 'per_piece', 'Standard', 50, '', 10730, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 11900, 'per_piece', NULL, NULL, NULL, NULL, '125lss(5.00mm)'),
(246, 3, '150 C Class(5.00mm)', 'per_piece', 'Standard', 5, '', 12300, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 13900, 'per_piece', NULL, NULL, NULL, NULL, '150lss(5.00mm)'),
(247, 3, '20OD 1.6mm ms pipe (4.6kg )', 'weight_x_cost', 'MS', 144, '4.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '20OD 1.6mm (4.6kg )'),
(248, 3, '25OD 1.6mm ms pipe (5.6kg)', 'weight_x_cost', 'MS', 34, '5.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '25OD 1.6mm'),
(249, 3, '25OD 1.6mm ms pipe (6.6kg)', 'weight_x_cost', 'MS', 117, '6.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '25OD 1.6mm'),
(250, 3, '32OD 1.6mm ms pipe (7.4kg)', 'weight_x_cost', 'MS', 62, '7.4 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '32OD 1.6mm'),
(251, 3, '32OD 1.6mm ms pipe (7.8kg)', 'weight_x_cost', 'MS', 50, '7.8 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '32OD 1.6mm'),
(252, 3, '38OD 1.6mm ms pipe(9.6kg )', 'weight_x_cost', 'MS', 75, '9.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '38OD 1.6mm(9.6kg )'),
(253, 3, '48OD 1.6mm ms pipe (10.6kg )', 'weight_x_cost', 'MS', 24, '10.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '48OD 1.6mm (10.6kg )'),
(254, 3, '48OD 1.6mm ms pipe (11.4kg )', 'weight_x_cost', 'MS', 62, '11.4 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '48OD 1.6mm (11.4kg )'),
(255, 3, '60OD 1.6mm ms pipe (13.6kg )', 'weight_x_cost', 'MS', 36, '13.6 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '60OD 1.6mm (13.6kg )'),
(256, 3, '60OD 1.6mm ms pipe (14kg )', 'weight_x_cost', 'MS', 68, '14.0 kg', 94, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 94, 'per_kg', NULL, NULL, NULL, NULL, '60OD 1.6mm (14kg )'),
(257, 3, '20OD 2mm ms pipe (5.6kg)', 'weight_x_cost', 'MS', 263, '5.6 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '20OD 2mm'),
(258, 3, '20OD 2.5mm ms pipe (7.8kg )', 'weight_x_cost', 'MS', 70, '7.8 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '20OD 2.5mm (7.8kg )'),
(259, 3, '25OD 2mm ms pipe (7.6kg )', 'weight_x_cost', 'MS', 144, '7.6 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '25OD 2mm (7.6kg )'),
(260, 3, '32OD 2mm ms pipe (9.4kg )', 'weight_x_cost', 'MS', 70, '9.4 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '32OD 2mm (9.4kg )'),
(261, 3, '38OD 2mm ms pipe (11.6kg)', 'weight_x_cost', 'MS', 42, '11.6 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '38OD 2mm'),
(262, 3, '38OD 2mm ms pipe (12.2kg)', 'weight_x_cost', 'MS', 31, '12.2 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '38OD 2mm'),
(263, 3, '48OD 2mm ms pipe (13.800kg)', 'weight_x_cost', 'MS', 123, '13.8 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '48OD 2mm'),
(264, 3, '60OD 2mm ms pipe (17.6kg )', 'weight_x_cost', 'MS', 104, '17.6 kg', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 92, 'per_kg', NULL, NULL, NULL, NULL, '60OD 2mm (17.6kg )'),
(265, 3, '12 Round CRC (1.4kg)', 'weight_x_cost', 'CRC', 50, 1.40, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12 Round CRC'),
(266, 3, '12 Round CRC (1.8kg)', 'weight_x_cost', 'CRC', 50, 1.80, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12 Round CRC'),
(267, 3, '12 Round CRC (2kg)', 'weight_x_cost', 'CRC', 50, 2.00, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12 Round CRC'),
(268, 3, '12 Round CRC (3.4kg)', 'weight_x_cost', 'CRC', 50, 3.40, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12 Round CRC'),
(269, 3, '25 Round CRC (3.2kg)', 'weight_x_cost', 'CRC', 50, 3.20, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25 Round CRC'),
(270, 3, '25 Round CRC (5.8kg)', 'weight_x_cost', 'CRC', 50, 5.80, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25 Round CRC'),
(271, 3, '12x12crc (1.8kg)', 'weight_x_cost', 'CRC', 50, 1.80, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12x12crc'),
(272, 3, '12x12crc (2kg)', 'weight_x_cost', 'CRC', 50, 2.00, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12x12crc'),
(273, 3, '12x12crc (3.2kg)', 'weight_x_cost', 'CRC', 50, 3.20, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '12x12crc'),
(274, 3, '20x20crc (4kg)', 'weight_x_cost', 'CRC', 50, 4.00, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '20x20crc'),
(275, 3, '20x20crc (5.4kg)', 'weight_x_cost', 'CRC', 50, 5.40, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '20x20crc'),
(276, 3, '25x25crc (4.4kg)', 'weight_x_cost', 'CRC', 50, 4.40, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25x25crc'),
(277, 3, '25x25crc (5.5kg)', 'weight_x_cost', 'CRC', 50, 5.50, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25x25crc'),
(278, 3, '25x25crc (5.6kg)', 'weight_x_cost', 'CRC', 50, 5.60, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25x25crc'),
(279, 3, '25x25crc (7.5kg)', 'weight_x_cost', 'CRC', 50, 7.50, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '25x25crc'),
(280, 3, '35x20(6.200) Egg Pipe (6.2kg)', 'weight_x_cost', 'CRC', 50, 6.20, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '35x20(6.200) Egg Pipe'),
(281, 3, '38x38 crc (6.8kg)', 'weight_x_cost', 'CRC', 50, 6.80, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '38x38 crc'),
(282, 3, '50x50crc (11kg)', 'weight_x_cost', 'CRC', 50, 11.00, 115, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 3, NULL, '20 Feet', NULL, NULL, 115, 'per_kg', NULL, NULL, NULL, NULL, '50x50crc'),
(283, 5, '8x4x24swg [0.60mm]GI SHEET', 'per_piece', 'GI', 50, '', 1650, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 1650, 'per_piece', NULL, NULL, NULL, NULL, '8x4x24swg [0.60mm]'),
(284, 5, '8x4x22swg [0.80mm]GI SHEET', 'per_piece', 'GI', 50, '', 2160, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 2160, 'per_piece', NULL, NULL, NULL, NULL, '8x4x22swg [0.80mm]'),
(285, 5, '8x4x20swg [1.00mm]GI SHEET', 'per_piece', 'GI', 50, '', 2750, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 2750, 'per_piece', NULL, NULL, NULL, NULL, '8x4x20swg [1.00mm]'),
(286, 5, '8x4x18wsg [1.20mm]GI SHEET', 'per_piece', 'GI', 50, '', 3200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 3200, 'per_piece', NULL, NULL, NULL, NULL, '8x4x18wsg [1.20mm]'),
(287, 5, '8x4x16swg [1.50mm]GI SHEET', 'per_piece', 'GI', 50, '', 3970, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 3970, 'per_piece', NULL, NULL, NULL, NULL, '8x4x16swg [1.50mm]'),
(288, 5, '8x4x14swg [2.00mm]GI SHEET', 'per_piece', 'GI', 50, '', 5200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 5200, 'per_piece', NULL, NULL, NULL, NULL, '8x4x14swg [2.00mm]'),
(289, 5, '8x4x12swg [2.50mm]GI SHEET', 'per_piece', 'GI', 50, '', 6600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 6600, 'per_piece', NULL, NULL, NULL, NULL, '8x4x12swg [2.50mm]'),
(290, 5, '8x4x10swg [3.00mm]GI SHEET', 'per_piece', 'GI', 50, '', 7950, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 7950, 'per_piece', NULL, NULL, NULL, NULL, '8x4x10swg [3.00mm]'),
(291, 5, '8X4X1MM 20 SWG GI PERFORATED SHEET', 'per_piece', 'GI', 50, '', 3500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 3500, 'per_piece', NULL, NULL, NULL, NULL, '8X4X1MM 20 SWG GI PERFORATED SHEET'),
(292, 5, '8X4X2MM 14 SWG GI PERFORATED SHEET', 'per_piece', 'GI', 50, '', 7200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 7200, 'per_piece', NULL, NULL, NULL, NULL, '8X4X2MM 14 SWG GI PERFORATED SHEET'),
(293, 5, '8x4x14G [2.00mm]HR SHEET', 'weight_x_cost', 'HR MS', 50, '52.0 kg', 4368, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 84, 'per_kg', NULL, NULL, NULL, NULL, '8x4x14G [2.00mm]'),
(294, 5, '6x4x14G [2.00mm]HR SHEET', 'weight_x_cost', 'HR MS', 50, '37.0 kg', 3182, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '6x4x14G [2.00mm]'),
(295, 5, '8x4x10G [3.00mm]HR SHEET', 'weight_x_cost', 'HR MS', 50, '75.0 kg', 6300, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 84, 'per_kg', NULL, NULL, NULL, NULL, '8x4x10G [3.00mm]'),
(296, 5, '8x4x4mm MS', 'weight_x_cost', 'HR MS', 50, '102.0 kg', 8568, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 84, 'per_kg', NULL, NULL, NULL, NULL, '8x4x4mm'),
(297, 5, '8x4x5mm MS', 'weight_x_cost', 'HR MS', 50, '126.0 kg', 10584, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 84, 'per_kg', NULL, NULL, NULL, NULL, '8x4x5mm'),
(298, 5, '8x4x6mm MS', 'weight_x_cost', 'HR MS', 50, '152.0 kg', 13376, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '8x4x6mm'),
(299, 5, '8x4x8mm MS', 'weight_x_cost', 'HR MS', 50, '202.0 kg', 17776, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '8x4x8mm'),
(300, 5, '8x4x10mm MS', 'weight_x_cost', 'HR MS', 50, '252.0 kg', 22176, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 88, 'per_kg', NULL, NULL, NULL, NULL, '8x4x10mm'),
(301, 5, '8x4x1mm crc', 'weight_x_cost', 'HR MS', 50, '29.8 kg', 2920.4, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 98, 'per_kg', NULL, NULL, NULL, NULL, '8x4x1mm'),
(302, 5, '8x4x1.2mm crc', 'weight_x_cost', 'HR MS', 50, '22.5 kg', 2205, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 98, 'per_kg', NULL, NULL, NULL, NULL, '8x4x1.2mm'),
(303, 5, '8x4x1.6mm crc', 'weight_x_cost', 'HR MS', 50, '42.0 kg', 4116, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 98, 'per_kg', NULL, NULL, NULL, NULL, '8x4x1.6mm'),
(304, 5, '8X4X2mm PLATE chequered', 'weight_x_cost', 'HR MS', 50, '52.5 kg', 4515, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '8X4X2mm PLATE chequered'),
(305, 5, '8x4x3mm  PLATE chequered', 'weight_x_cost', 'HR MS', 50, '75.5 kg', 6493, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '8x4x3mm  PLATE chequered'),
(306, 5, '8x4x4mm  PLATE chequered', 'weight_x_cost', 'HR MS', 50, '102.0 kg', 8772, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '8x4x4mm  PLATE chequered'),
(307, 5, '8x4x5mm  PLATE chequered', 'weight_x_cost', 'HR MS', 50, '126.0 kg', 10836, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '8x4x5mm  PLATE chequered'),
(308, 5, '8x4x6mm  PLATE chequered', 'weight_x_cost', 'HR MS', 50, '152.0 kg', 13072, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 7, NULL, '8x4 Feet', NULL, NULL, 86, 'per_kg', NULL, NULL, NULL, NULL, '8x4x6mm  PLATE chequered'),
(309, 5, '8x4x8swg   [4.00mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 17300, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 17300, 'per_piece', NULL, NULL, NULL, NULL, '8x4x8swg   [4.00mm]'),
(310, 5, '8x4x10swg [3.00mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 13260, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 13260, 'per_piece', NULL, NULL, NULL, NULL, '8x4x10swg [3.00mm]'),
(311, 5, '8x4x12swg [2.50mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 10700, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 10700, 'per_piece', NULL, NULL, NULL, NULL, '8x4x12swg [2.50mm]'),
(312, 5, '8x4x14swg [2.00mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 8670, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 8670, 'per_piece', NULL, NULL, NULL, NULL, '8x4x14swg [2.00mm]'),
(313, 5, '8x4x16swg [1.50mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 6630, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 6630, 'per_piece', NULL, NULL, NULL, NULL, '8x4x16swg [1.50mm]'),
(314, 5, '8x4x18swg [1.20mm]aluminium  PLAIN', 'per_piece', 'Aluminium', 50, '', 5600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 9, NULL, '8x4 Feet', NULL, NULL, 5600, 'per_piece', NULL, NULL, NULL, NULL, '8x4x18swg [1.20mm]'),
(315, 5, '8x4x8swg   [4.00mm]aluminium CHQ', 'per_piece', 'Aluminium', 50, '', 17500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 17500, 'per_piece', NULL, NULL, NULL, NULL, '8x4x8swg   [4.00mm]'),
(316, 5, '8x4x10swg [3.00mm]aluminium  CHQ', 'per_piece', 'Aluminium', 50, '', 13400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 13400, 'per_piece', NULL, NULL, NULL, NULL, '8x4x10swg [3.00mm]'),
(317, 5, '8x4x12swg [2.50mm]aluminium  CHQ', 'per_piece', 'Aluminium', 50, '', 11000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 11000, 'per_piece', NULL, NULL, NULL, NULL, '8x4x12swg [2.50mm]'),
(318, 5, '8x4x14swg [2.00mm]aluminium  CHQ', 'per_piece', 'Aluminium', 50, '', 9270, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 9270, 'per_piece', NULL, NULL, NULL, NULL, '8x4x14swg [2.00mm]'),
(319, 5, '8x4x16swg [1.50mm]aluminium  CHQ', 'per_piece', 'Aluminium', 50, '', 7280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 7280, 'per_piece', NULL, NULL, NULL, NULL, '8x4x16swg [1.50mm]'),
(320, 5, '8x4x18swg [1.20mm]aluminium  CHQ', 'per_piece', 'Aluminium', 50, '', 6180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 8, NULL, '8x4 Feet', NULL, NULL, 6180, 'per_piece', NULL, NULL, NULL, NULL, '8x4x18swg [1.20mm]'),
(321, 8, '8x4x6mm      Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '6.0mm'),
(322, 8, '8x4x8mm      Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '8.0mm'),
(323, 8, '8x4x10mm    Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '10.0mm'),
(324, 8, '8x4x12mm    Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '12.0mm'),
(325, 8, '8x4x14mm    Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '14.0mm'),
(326, 8, '8x4x16mm    Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '16.0mm'),
(327, 8, '8x4x18mm    Eco Pro', 'per_piece', 'EcoPro', 50, '', 92, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 92, 'per_piece', NULL, NULL, NULL, NULL, '18.0mm'),
(328, 8, '8x4x25mm    Eco pro', 'per_piece', 'EcoPro', 50, '', 110, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 110, 'per_piece', NULL, NULL, NULL, NULL, '25.0mm'),
(329, 8, '6" x10ft 8mm wooden textured plank', 'per_piece', 'EcoPro', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 14, NULL, '8x4 Feet', NULL, NULL, 220, 'per_piece', NULL, NULL, NULL, NULL, '6" x10ft 8mm wooden textured plank'),
(330, 8, '1.95x1.95 x6mm Cealing panel', 'per_piece', 'EcoPro', 50, '', 98, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 13, NULL, '8x4 Feet', NULL, NULL, 98, 'per_piece', NULL, NULL, NULL, NULL, '1.95x1.95 x6mm Cealing panel'),
(331, 10, 'EG Gutter 5mtr white 160mm', 'per_piece', 'Euro Guard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(332, 10, 'EG Gutter 3mtr white 160', 'per_piece', 'Euro Guard', 50, '', 800, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '3 Meters', NULL, NULL, 800, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(333, 10, 'EG Plain Corner 45 white 160mm', 'per_piece', 'Euro Guard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 350, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(334, 10, 'EG Corner Drop white 160mm', 'per_piece', 'Euro Guard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(335, 10, 'EG Centre Drop white 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(336, 10, 'EG End Drop white 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(337, 10, 'EG PVC Clamp with Handle white 160mm', 'per_piece', 'Euro Guard', 50, '', 160, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 160, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(338, 10, 'EG End Cap white 160mm', 'per_piece', 'Euro Guard', 50, '', 150, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 150, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(339, 10, 'EG Centre Jointer white 160mm', 'per_piece', 'Euro Guard', 50, '', 170, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 170, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(340, 10, 'EG Leaf Guard white 1mtrs', 'per_piece', 'Euro Guard', 50, '', 290, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 290, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(341, 10, 'EG Round X Square Adaptor white', 'per_piece', 'Euro Guard', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 220, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(342, 10, 'EG HySquare Pipe 5mtr white', 'per_piece', 'Euro Guard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(343, 10, 'EG HySquare Pipe 3mtr white', 'per_piece', 'Euro Guard', 50, '', 850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '3 Meters', NULL, NULL, 850, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(344, 10, 'EG Square Tee (Junction) white', 'per_piece', 'Euro Guard', 50, '', 280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 280, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(345, 10, 'EG Square Elbow 90 white', 'per_piece', 'Euro Guard', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 220, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(346, 10, 'EG Square Elbow 45 white', 'per_piece', 'Euro Guard', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 220, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(347, 10, 'EG Square Coupler white 160mm', 'per_piece', 'Euro Guard', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 220, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(348, 10, 'EG Square Wall Clamp white', 'per_piece', 'Euro Guard', 50, '', 40, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 40, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(349, 10, 'EG Gutter 5mtr grey 160mm', 'per_piece', 'Euro Guard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(350, 10, 'EG Gutter 3mtr grey 160', 'per_piece', 'Euro Guard', 50, '', 800, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '3 Meters', NULL, NULL, 800, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(351, 10, 'EG Plain Corner 45 grey 160mm', 'per_piece', 'Euro Guard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 350, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(352, 10, 'EG Corner Drop grey 160mm', 'per_piece', 'Euro Guard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(353, 10, 'EG Centre Drop grey 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(354, 10, 'EG End Drop grey 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(355, 10, 'EG PVC Clamp with Handle grey 160mm', 'per_piece', 'Euro Guard', 50, '', 160, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 160, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(356, 10, 'EG End Cap grey 160mm', 'per_piece', 'Euro Guard', 50, '', 150, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 150, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(357, 10, 'EG Centre Jointer grey 160mm', 'per_piece', 'Euro Guard', 50, '', 170, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 170, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(358, 10, 'EG Gutter 5mtr red 160mm', 'per_piece', 'Euro Guard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(359, 10, 'EG Gutter 3mtr red 160', 'per_piece', 'Euro Guard', 50, '', 800, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '3 Meters', NULL, NULL, 800, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(360, 10, 'EG Plain Corner 45 red 160mm', 'per_piece', 'Euro Guard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 350, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(361, 10, 'EG Corner Drop red 160mm', 'per_piece', 'Euro Guard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(362, 10, 'EG Centre Drop red 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(363, 10, 'EG End Drop red 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(364, 10, 'EG PVC Clamp with Handle red 160mm', 'per_piece', 'Euro Guard', 50, '', 160, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 160, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(365, 10, 'EG End Cap red 160mm', 'per_piece', 'Euro Guard', 50, '', 150, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 150, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(366, 10, 'EG Centre Jointer red 160mm', 'per_piece', 'Euro Guard', 50, '', 170, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 170, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(367, 10, 'EG Gutter 5mtr brown 160mm', 'per_piece', 'Euro Guard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(368, 10, 'EG Plain Corner 45 brown 160mm', 'per_piece', 'Euro Guard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 350, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(369, 10, 'EG Corner Drop brown 160mm', 'per_piece', 'Euro Guard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(370, 10, 'EG Centre Drop brown 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(371, 10, 'EG End Drop brown 160mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(372, 10, 'EG PVC Clamp with Handle brown 160mm', 'per_piece', 'Euro Guard', 50, '', 160, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 160, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(373, 10, 'EG End Cap brown 160mm', 'per_piece', 'Euro Guard', 50, '', 150, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 150, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(374, 10, 'EG Centre Jointer brown 160mm', 'per_piece', 'Euro Guard', 50, '', 170, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 170, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(375, 10, 'EG Gutter 5mtr white 200mm', 'per_piece', 'Euro Guard', 50, '', 2400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 2400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(376, 10, 'EG Gutter 3mtr white 200mm', 'per_piece', 'Euro Guard', 50, '', 1600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '3 Meters', NULL, NULL, 1600, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(377, 10, 'EG Corner white 200mm', 'per_piece', 'Euro Guard', 50, '', 500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 500, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(378, 10, 'EG Corner Drop white 200mm', 'per_piece', 'Euro Guard', 50, '', 550, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 550, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(379, 10, 'EG Centre Drop white 200mm', 'per_piece', 'Euro Guard', 50, '', 450, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 450, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(380, 10, 'EG End Drop white 200mm', 'per_piece', 'Euro Guard', 50, '', 450, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 450, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(381, 10, 'EG PVC Clamp with Handle white 200mm', 'per_piece', 'Euro Guard', 50, '', 300, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 300, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(382, 10, 'EG End Cap white 200mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(383, 10, 'EG Centre Jointer white 200mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(384, 10, 'EG Round X Square Adaptor white 200mm', 'per_piece', 'Euro Guard', 50, '', 250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 250, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(385, 10, 'EG Gutter 5mtr white 320mm', 'per_piece', 'Euro Guard', 50, '', 4400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 17, NULL, '5 Meters', NULL, NULL, 4400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(386, 10, 'EG Plain Corner white 320mm', 'per_piece', 'Euro Guard', 50, '', 2000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 2000, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(387, 10, 'EG Corner Drop white 320mm', 'per_piece', 'Euro Guard', 50, '', 2200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 2200, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(388, 10, 'EG Centre Drop white 320mm', 'per_piece', 'Euro Guard', 50, '', 1400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 1400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(389, 10, 'EG End Drop white 320mm', 'per_piece', 'Euro Guard', 50, '', 1400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 1400, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(390, 10, 'EG PVC Clamp with Handle white 320mm', 'per_piece', 'Euro Guard', 50, '', 450, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 450, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(391, 10, 'EG End Cap white 320mm', 'per_piece', 'Euro Guard', 50, '', 450, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 450, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(392, 10, 'EG Centre Jointer white 320mm', 'per_piece', 'Euro Guard', 50, '', 600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 18, NULL, 'Standard', NULL, NULL, 600, 'per_piece', NULL, NULL, NULL, NULL, '160mm'),
(393, 11, 'GI Chainlink 2 x 2 x 2.5 mm    3ft', 'per_bundle', 'Standard', 50, '', 3400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 3400, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5 mm    3ft'),
(394, 11, 'GI Chainlink 2 x 2 x 2.5mm     4ft', 'per_bundle', 'Standard', 50, '', 4500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 4500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm     4ft'),
(395, 11, 'GI Chainlink 2 x 2 x 2.5mm     5ft', 'per_bundle', 'Standard', 50, '', 5500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 5500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm     5ft'),
(396, 11, 'GI Chainlink 2 x 2 x 2.5mm     6ft', 'per_bundle', 'Standard', 50, '', 6500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 6500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm     6ft'),
(397, 11, 'GI Chainlink 2 x 2 x 3mm      3ft', 'per_bundle', 'Standard', 50, '', 4200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 4200, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm      3ft'),
(398, 11, 'GI Chainlink 2 x 2 x 3 mm     4ft', 'per_bundle', 'Standard', 50, '', 5500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 5500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3 mm     4ft'),
(399, 11, 'GI Chainlink 2 x 2 x 3mm      5ft', 'per_bundle', 'Standard', 50, '', 6700, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 6700, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm      5ft'),
(400, 11, 'GI Chainlink 2 x 2 x 3mm      6ft', 'per_bundle', 'Standard', 50, '', 7900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 7900, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm      6ft'),
(401, 11, 'GI Chainlink 2 x 2 x 3mm      8ft', 'per_bundle', 'Standard', 50, '', 11000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 11000, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm      8ft'),
(402, 11, 'GI Chainlink 3 x 3 x 3mm     3ft', 'per_bundle', 'Standard', 50, '', 3400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 3400, 'per_bundle', NULL, NULL, NULL, NULL, '3 x 3 x 3mm     3ft'),
(403, 11, 'GI Chainlink 3 x 3 x 3mm     4ft', 'per_bundle', 'Standard', 50, '', 4400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 4400, 'per_bundle', NULL, NULL, NULL, NULL, '3 x 3 x 3mm     4ft'),
(404, 11, 'GI Chainlink 3 x 3 x 3mm     5ft', 'per_bundle', 'Standard', 50, '', 5500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 5500, 'per_bundle', NULL, NULL, NULL, NULL, '3 x 3 x 3mm     5ft'),
(405, 11, 'GI Chainlink 3 x 3 x 3mm     6ft', 'per_bundle', 'Standard', 50, '', 6500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 6500, 'per_bundle', NULL, NULL, NULL, NULL, '3 x 3 x 3mm     6ft'),
(406, 11, 'GI Chainlink 40 x 40 x 2.7mm    3ft', 'per_bundle', 'Standard', 50, '', 4900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 4900, 'per_bundle', NULL, NULL, NULL, NULL, '40 x 40 x 2.7mm    3ft'),
(407, 11, 'GI Chainlink 40 x 40 x 2.7mm   4ft', 'per_bundle', 'Standard', 50, '', 6400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 6400, 'per_bundle', NULL, NULL, NULL, NULL, '40 x 40 x 2.7mm   4ft'),
(408, 11, 'GI Chainlink 40 x 40 x 2.7mm   5ft', 'per_bundle', 'Standard', 50, '', 8500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 8500, 'per_bundle', NULL, NULL, NULL, NULL, '40 x 40 x 2.7mm   5ft'),
(409, 11, 'GI Chainlink 40 x 40 x 2.7mm   6ft', 'per_bundle', 'Standard', 50, '', 10000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 10000, 'per_bundle', NULL, NULL, NULL, NULL, '40 x 40 x 2.7mm   6ft'),
(410, 11, 'GI Chainlink 2.5x 2.5 x 4mm      3ft', 'per_bundle', 'Standard', 50, '', 4600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 4600, 'per_bundle', NULL, NULL, NULL, NULL, '2.5x 2.5 x 4mm      3ft'),
(411, 11, 'GI Chainlink 2.5x 2.5 x 4mm     4ft', 'per_bundle', 'Standard', 50, '', 5900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 5900, 'per_bundle', NULL, NULL, NULL, NULL, '2.5x 2.5 x 4mm     4ft'),
(412, 11, 'GI Chainlink 2.5mm barbed wire Gi 180mtrs', 'per_bundle', 'Standard', 50, '', 3200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 3200, 'per_bundle', NULL, NULL, NULL, NULL, '2.5mm barbed wire Gi 180mtrs'),
(413, 11, 'GI Chainlink 2.5mm barbed wire Gi 220mtrs', 'per_bundle', 'Standard', 50, '', 3900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 19, NULL, '15m Bundle', NULL, NULL, 3900, 'per_bundle', NULL, NULL, NULL, NULL, '2.5mm barbed wire Gi 220mtrs'),
(414, 7, '10x75  Fastners', 'per_piece', 'Standard', 50, '', 16, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 16, 'per_piece', NULL, NULL, NULL, NULL, '10x75'),
(415, 7, '10x100 Fastners', 'per_piece', 'Standard', 50, '', 18, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 18, 'per_piece', NULL, NULL, NULL, NULL, '10x100'),
(416, 7, '12x75 Fastners', 'per_piece', 'Standard', 50, '', 18, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 18, 'per_piece', NULL, NULL, NULL, NULL, '12x75'),
(417, 7, '12x100 Fastners', 'per_piece', 'Standard', 50, '', 22, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 22, 'per_piece', NULL, NULL, NULL, NULL, '12x100'),
(418, 7, '12x125 Fastners', 'per_piece', 'Standard', 50, '', 30, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 30, 'per_piece', NULL, NULL, NULL, NULL, '12x125'),
(419, 7, '12x150 Fastners', 'per_piece', 'Standard', 50, '', 35, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 35, 'per_piece', NULL, NULL, NULL, NULL, '12x150'),
(420, 7, '16x150 Fastners', 'per_piece', 'Standard', 50, '', 60, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 60, 'per_piece', NULL, NULL, NULL, NULL, '16x150'),
(421, 7, '16x125 Fastners', 'per_piece', 'Standard', 50, '', 55, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 55, 'per_piece', NULL, NULL, NULL, NULL, '16x125'),
(422, 7, '16x100 Fastners', 'per_piece', 'Standard', 50, '', 45, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 45, 'per_piece', NULL, NULL, NULL, NULL, '16x100'),
(423, 7, '4inch cutting wheel', 'per_piece', 'Standard', 50, '', 14, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 14, 'per_piece', NULL, NULL, NULL, NULL, '4inch'),
(424, 7, '14inch cutting wheel', 'per_piece', 'Standard', 50, '', 130, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 130, 'per_piece', NULL, NULL, NULL, NULL, '14inch'),
(425, 7, '4inch Grinding Wheel', 'per_piece', 'Standard', 50, '', 30, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 30, 'per_piece', NULL, NULL, NULL, NULL, '4inch'),
(426, 7, '25mm sds', 'per_piece', 'Standard', 50, '', 4, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 4, 'per_piece', NULL, NULL, NULL, NULL, '25mm'),
(427, 7, '45mm sds', 'per_piece', 'Standard', 50, '', 5, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 5, 'per_piece', NULL, NULL, NULL, NULL, '45mm'),
(428, 7, '55mm sds', 'per_piece', 'Standard', 50, '', 6, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 6, 'per_piece', NULL, NULL, NULL, NULL, '55mm'),
(429, 7, '65mm sds', 'per_piece', 'Standard', 50, '', 7, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 7, 'per_piece', NULL, NULL, NULL, NULL, '65mm'),
(430, 7, '75mm sds', 'per_piece', 'Standard', 50, '', 9, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 9, 'per_piece', NULL, NULL, NULL, NULL, '75mm'),
(431, 7, '100mm sds', 'per_piece', 'Standard', 50, '', 18, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 18, 'per_piece', NULL, NULL, NULL, NULL, '100mm'),
(432, 7, '125mm sds', 'per_piece', 'Standard', 50, '', 23, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 23, 'per_piece', NULL, NULL, NULL, NULL, '125mm'),
(433, 7, '10swg [3.15]', 'per_piece', 'Standard', 50, '', 310, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 310, 'per_piece', NULL, NULL, NULL, NULL, '10swg [3.15]'),
(434, 7, '12swg [2.50]', 'per_piece', 'Standard', 50, '', 380, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 380, 'per_piece', NULL, NULL, NULL, NULL, '12swg [2.50]'),
(435, 7, '.25sds', 'per_piece', 'Standard', 50, '', 0.4, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 0.4, 'per_piece', NULL, NULL, NULL, NULL, .25),
(436, 7, '.40sds', 'per_piece', 'Standard', 50, '', 0.6, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 0.6, 'per_piece', NULL, NULL, NULL, NULL, .40),
(437, 7, '.55sds', 'per_piece', 'Standard', 50, '', 0.8, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 0.8, 'per_piece', NULL, NULL, NULL, NULL, .55),
(438, 7, '.68sds', 'per_piece', 'Standard', 50, '', 1, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1, 'per_piece', NULL, NULL, NULL, NULL, .68),
(439, 7, '4x4x5', 'per_piece', 'Standard', 50, '', 50, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 50, 'per_piece', NULL, NULL, NULL, NULL, '4x4x5'),
(440, 7, '4x4x6', 'per_piece', 'Standard', 50, '', 60, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 60, 'per_piece', NULL, NULL, NULL, NULL, '4x4x6'),
(441, 7, '4x4x8', 'per_piece', 'Standard', 50, '', 80, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 80, 'per_piece', NULL, NULL, NULL, NULL, '4x4x8'),
(442, 7, '5x5x6', 'per_piece', 'Standard', 50, '', 90, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 90, 'per_piece', NULL, NULL, NULL, NULL, '5x5x6'),
(443, 7, '5x5x8', 'per_piece', 'Standard', 50, '', 100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 100, 'per_piece', NULL, NULL, NULL, NULL, '5x5x8'),
(444, 7, '5x5x10', 'per_piece', 'Standard', 50, '', 120, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 120, 'per_piece', NULL, NULL, NULL, NULL, '5x5x10'),
(445, 7, '6x6x6', 'per_piece', 'Standard', 50, '', 120, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 120, 'per_piece', NULL, NULL, NULL, NULL, '6x6x6'),
(446, 7, '6x6x8', 'per_piece', 'Standard', 50, '', 180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 180, 'per_piece', NULL, NULL, NULL, NULL, '6x6x8'),
(447, 7, '6x6x10', 'per_piece', 'Standard', 50, '', 200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 200, 'per_piece', NULL, NULL, NULL, NULL, '6x6x10'),
(448, 7, '8x8x6', 'per_piece', 'Standard', 50, '', 180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 180, 'per_piece', NULL, NULL, NULL, NULL, '8x8x6'),
(449, 7, '8x8x8', 'per_piece', 'Standard', 50, '', 260, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 260, 'per_piece', NULL, NULL, NULL, NULL, '8x8x8'),
(450, 7, '8x8x10', 'per_piece', 'Standard', 50, '', 320, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 320, 'per_piece', NULL, NULL, NULL, NULL, '8x8x10'),
(451, 7, '8x8x12', 'per_piece', 'Standard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 400, 'per_piece', NULL, NULL, NULL, NULL, '8x8x12'),
(452, 7, '10x10x8', 'per_piece', 'Standard', 50, '', 500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 500, 'per_piece', NULL, NULL, NULL, NULL, '10x10x8'),
(453, 7, '10x10x10', 'per_piece', 'Standard', 50, '', 600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 600, 'per_piece', NULL, NULL, NULL, NULL, '10x10x10'),
(454, 7, '10x10x12', 'per_piece', 'Standard', 50, '', 700, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 700, 'per_piece', NULL, NULL, NULL, NULL, '10x10x12'),
(455, 7, '12x12x8', 'per_piece', 'Standard', 50, '', 600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 600, 'per_piece', NULL, NULL, NULL, NULL, '12x12x8'),
(456, 7, '12x12x10', 'per_piece', 'Standard', 50, '', 700, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 700, 'per_piece', NULL, NULL, NULL, NULL, '12x12x10'),
(457, 7, '12x12x12', 'per_piece', 'Standard', 50, '', 950, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 950, 'per_piece', NULL, NULL, NULL, NULL, '12x12x12'),
(458, 7, '16x16x12', 'per_piece', 'Standard', 50, '', 1280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1280, 'per_piece', NULL, NULL, NULL, NULL, '16x16x12'),
(459, 7, '1616x16', 'per_piece', 'Standard', 50, '', 1680, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1680, 'per_piece', NULL, NULL, NULL, NULL, '1616x16'),
(460, 7, '24x24x12', 'per_piece', 'Standard', 50, '', 3600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 3600, 'per_piece', NULL, NULL, NULL, NULL, '24x24x12'),
(461, 7, '24x24x16', 'per_piece', 'Standard', 50, '', 4600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 4600, 'per_piece', NULL, NULL, NULL, NULL, '24x24x16'),
(462, 7, 'Asian app 10mtrs roll', 'per_piece', 'Standard', 50, '', 2700, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 2700, 'per_piece', NULL, NULL, NULL, NULL, 'Asian app 10mtrs roll'),
(463, 7, '20ltrs primer bitumen', 'per_piece', 'Standard', 50, '', 3800, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 3800, 'per_piece', NULL, NULL, NULL, NULL, '20ltrs primer bitumen'),
(464, 7, 'Bamboo UPVC Profile Ridges', 'per_piece', 'Standard', 50, '', 780, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 780, 'per_piece', NULL, NULL, NULL, NULL, 'Bamboo UPVC Profile Ridges'),
(465, 7, 'Bamboo UPVC diagonal Ridges', 'per_piece', 'Standard', 50, '', 680, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 680, 'per_piece', NULL, NULL, NULL, NULL, 'Bamboo UPVC diagonal Ridges'),
(466, 7, 'Bamboo UPVC 2mtr V Ridge', 'per_piece', 'Standard', 50, '', 1180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1180, 'per_piece', NULL, NULL, NULL, NULL, 'Bamboo UPVC 2mtr V Ridge'),
(467, 7, 'Bamboo UPVC Side eaveas', 'per_piece', 'Standard', 50, '', 550, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 550, 'per_piece', NULL, NULL, NULL, NULL, 'Bamboo UPVC Side eaveas'),
(468, 7, '8ft Georoof Red Ridges', 'per_piece', 'Standard', 50, '', 900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 900, 'per_piece', NULL, NULL, NULL, NULL, '8ft Georoof Red Ridges'),
(469, 7, '8ft Georoof  Yellow Ridges', 'per_piece', 'Standard', 50, '', 950, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 950, 'per_piece', NULL, NULL, NULL, NULL, '8ft Georoof  Yellow Ridges'),
(470, 7, '8ft Georoof Grey Ridges', 'per_piece', 'Standard', 50, '', 950, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 950, 'per_piece', NULL, NULL, NULL, NULL, '8ft Georoof Grey Ridges'),
(471, 7, '2.5mtr JSW Ridge', 'per_piece', 'Standard', 50, '', 950, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 950, 'per_piece', NULL, NULL, NULL, NULL, '2.5mtr JSW Ridge'),
(472, 7, '3mtr JSW Ridge', 'per_piece', 'Standard', 50, '', 1100, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1100, 'per_piece', NULL, NULL, NULL, NULL, '3mtr JSW Ridge'),
(473, 7, 'TATA Red Ridge 3mtr', 'per_piece', 'Standard', 50, '', 1250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1250, 'per_piece', NULL, NULL, NULL, NULL, 'TATA Red Ridge 3mtr'),
(474, 7, 'TATA Blue Ridge', 'per_piece', 'Standard', 50, '', 1250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1250, 'per_piece', NULL, NULL, NULL, NULL, 'TATA Blue Ridge'),
(475, 7, 'TATA Green Ridge', 'per_piece', 'Standard', 50, '', 1250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1250, 'per_piece', NULL, NULL, NULL, NULL, 'TATA Green Ridge'),
(476, 7, 'TATA Grey Ridge', 'per_piece', 'Standard', 50, '', 1250, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 12, NULL, 'Standard', NULL, NULL, 1250, 'per_piece', NULL, NULL, NULL, NULL, 'TATA Grey Ridge'),
(477, 12, '1/2 x 1/2 x 1.8mm  3ft   GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4600, 'per_bundle', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm  3ft'),
(478, 12, '1/2 x 1/2 x 1.8mm  3ft   GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 340, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 340, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm  3ft'),
(479, 12, '1/2 x 1/2 x 1.8mm 4ft   GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 6400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 6400, 'per_bundle', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm 4ft'),
(480, 12, '1/2 x 1/2 x 1.8mm 4ft   GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 460, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 460, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm 4ft'),
(481, 12, '1/2 x 1/2 x 2.3mm 3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 6900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 6900, 'per_bundle', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 3ft'),
(482, 12, '1/2 x 1/2 x 2.3mm 3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 520, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 520, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 3ft'),
(483, 12, '1/2 x 1/2 x 2.3mm 4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 9500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 9500, 'per_bundle', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 4ft'),
(484, 12, '1/2 x 1/2 x 2.3mm 4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 720, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 720, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 4ft'),
(485, 12, '1/2 x 1/2 x 2.3mm  5ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 11500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 11500, 'per_bundle', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm  5ft'),
(486, 12, '1/2 x 1/2 x 2.3mm  5ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 820, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 820, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm  5ft'),
(487, 12, '1 x 1 x 2mm  3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4500, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2mm  3ft'),
(488, 12, '1 x 1 x 2mm  3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 330, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 330, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2mm  3ft'),
(489, 12, '1 x 1 x 2mm 4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 5200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 5200, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2mm 4ft'),
(490, 12, '1 x 1 x 2mm 4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 390, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 390, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2mm 4ft'),
(491, 12, '1 x 1 x 2.5mm    3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4900, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm    3ft'),
(492, 12, '1 x 1 x 2.5mm    3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 360, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 360, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm    3ft'),
(493, 12, '1 x 1 x 2.5mm      4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 6200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 6200, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm      4ft'),
(494, 12, '1 x 1 x 2.5mm      4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 460, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 460, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm      4ft'),
(495, 12, '1 x 1 x 2.5mm        5ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 8500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 8500, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        5ft'),
(496, 12, '1 x 1 x 2.5mm        5ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 640, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 640, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        5ft'),
(497, 12, '1 x 1 x 2.5mm        6ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 11000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 11000, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        6ft'),
(498, 12, '1 x 1 x 2.5mm        6ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 820, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 820, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        6ft'),
(499, 12, '1 x 1 x 3mm        3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 5900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 5900, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        3ft'),
(500, 12, '1 x 1 x 3mm        3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 430, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 430, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        3ft'),
(501, 12, '1 x 1 x 3mm        4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 7900, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 7900, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        4ft'),
(502, 12, '1 x 1 x 3mm        4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 570, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 570, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        4ft'),
(503, 12, '1 x 1 x 3mm        5ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 10200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 10200, 'per_bundle', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        5ft'),
(504, 12, '1 x 1 x 3mm        5ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 740, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 740, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        5ft'),
(505, 12, '2 x 1 x 2.5mm         3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 1 x 2.5mm         3ft'),
(506, 12, '2 x 1 x 2.5mm         3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 350, 'per_meter', NULL, NULL, NULL, NULL, '2 x 1 x 2.5mm         3ft'),
(507, 12, '2 x 1 x 2.5         4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 5200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 5200, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 1 x 2.5         4ft'),
(508, 12, '2 x 1 x 2.5         4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 400, 'per_meter', NULL, NULL, NULL, NULL, '2 x 1 x 2.5         4ft'),
(509, 12, '2 x 2 x 2.5mm         3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 3600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 3600, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         3ft'),
(510, 12, '2 x 2 x 2.5mm         3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 280, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         3ft'),
(511, 12, '2 x 2 x 2.5mm         4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4600, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         4ft'),
(512, 12, '2 x 2 x 2.5mm         4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 350, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         4ft'),
(513, 12, '2 x 2 x 2.5mm          5ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 5600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 5600, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm          5ft'),
(514, 12, '2 x 2 x 2.5mm          5ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 420, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 420, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm          5ft'),
(515, 12, '2 x 2 x 3mm             3ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 4200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 4200, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm             3ft'),
(516, 12, '2 x 2 x 3mm             3ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 320, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 320, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm             3ft'),
(517, 12, '2 x 2 x 3mm            4ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 5500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 5500, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            4ft'),
(518, 12, '2 x 2 x 3mm            4ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 420, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 420, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            4ft'),
(519, 12, '2 x 2 x 3mm            5ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 7600, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 7600, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            5ft'),
(520, 12, '2 x 2 x 3mm            5ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 550, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 550, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            5ft'),
(521, 12, '2 x 2 x 3mm            6ft GI MESH (15m Bundle)', 'per_bundle', 'Standard', 50, '', 10000, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 21, NULL, '15m Bundle', NULL, NULL, 10000, 'per_bundle', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            6ft'),
(522, 12, '2 x 2 x 3mm            6ft GI MESH (Per Meter)', 'per_meter', 'Standard', 50, '', 720, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 22, NULL, 'Per Running Meter', NULL, NULL, 720, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            6ft'),
(523, 13, '4ft Frosted Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Polycarbonate'),
(524, 13, '4ft Clear Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '4ft Clear Polycarbonate'),
(525, 13, '4ft Crystal Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Crystal Polycarbonate'),
(526, 13, '4ft Water Brown Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Water Brown Polycarbonate'),
(527, 13, '4ft Frosted Brown Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Brown Polycarbonate'),
(528, 13, '4ft Frosted Blue Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Blue Polycarbonate'),
(529, 13, '4ft Frosted Green Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Green Polycarbonate'),
(530, 13, '5ft Frosted Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Frosted Polycarbonate'),
(531, 13, '5ft Clear Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Clear Polycarbonate'),
(532, 13, '5ft Water Brown Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Water Brown Polycarbonate'),
(533, 13, '5ft Frosted Brown Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Frosted Brown Polycarbonate'),
(534, 13, '6ft Frosted Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '6ft Frosted Polycarbonate'),
(535, 13, '6ft Clear Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '6ft Clear Polycarbonate'),
(536, 13, '7ft Frosted Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 2200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 2200, 'per_meter', NULL, NULL, NULL, NULL, '7ft Frosted Polycarbonate'),
(537, 13, '7ft Clear Polycarbonate', 'per_meter', 'Polycarbonate', 50, '', 2200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 23, NULL, 'Per Running Meter', NULL, NULL, 2200, 'per_meter', NULL, NULL, NULL, NULL, '7ft Clear Polycarbonate'),
(538, 14, 'RED ROLL 1FT', 'per_meter', 'Standard', 50, '', 150, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 150, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 1FT'),
(539, 14, 'RED ROLL 1.5FT', 'per_meter', 'Standard', 50, '', 180, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 180, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 1.5FT'),
(540, 14, 'RED ROLL 2FT', 'per_meter', 'Standard', 50, '', 220, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 220, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 2FT'),
(541, 14, 'RED ROLL 2.5FT', 'per_meter', 'Standard', 50, '', 280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 280, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 2.5FT'),
(542, 14, 'RED ROLL 3FT', 'per_meter', 'Standard', 50, '', 340, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 340, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 3FT'),
(543, 14, 'RED ROLL 4FT', 'per_meter', 'Standard', 50, '', 450, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 25, NULL, 'Per Running Meter', NULL, NULL, 450, 'per_meter', NULL, NULL, NULL, NULL, 'RED ROLL 4FT'),
(544, 14, '1/2 x 1/2 x 1.8mm  3ft   GI MESH', 'per_meter', 'Standard', 50, '', 340, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 340, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm  3ft   GI MESH'),
(545, 14, '1/2 x 1/2 x 1.8mm 4ft   GI MESH', 'per_meter', 'Standard', 50, '', 460, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 460, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 1.8mm 4ft   GI MESH'),
(546, 14, '1/2 x 1/2 x 2.3mm 3ft GI MESH', 'per_meter', 'Standard', 50, '', 520, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 520, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 3ft GI MESH'),
(547, 14, '1/2 x 1/2 x 2.3mm 4ft GI MESH', 'per_meter', 'Standard', 50, '', 720, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 720, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm 4ft GI MESH'),
(548, 14, '1/2 x 1/2 x 2.3mm  5ft GI MESH', 'per_meter', 'Standard', 50, '', 820, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 820, 'per_meter', NULL, NULL, NULL, NULL, '1/2 x 1/2 x 2.3mm  5ft GI MESH'),
(549, 14, '1 x 1 x 2mm  3ft GI MESH', 'per_meter', 'Standard', 50, '', 330, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 330, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2mm  3ft GI MESH'),
(550, 14, '1 x 1 x 2mm 4ft GI MESH', 'per_meter', 'Standard', 50, '', 390, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 390, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2mm 4ft GI MESH'),
(551, 14, '1 x 1 x 2.5mm    3ft GI MESH', 'per_meter', 'Standard', 50, '', 360, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 360, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm    3ft GI MESH'),
(552, 14, '1 x 1 x 2.5mm      4ft GI MESH', 'per_meter', 'Standard', 50, '', 460, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 460, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm      4ft GI MESH'),
(553, 14, '1 x 1 x 2.5mm        5ft GI MESH', 'per_meter', 'Standard', 50, '', 640, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 640, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        5ft GI MESH'),
(554, 14, '1 x 1 x 2.5mm        6ft GI MESH', 'per_meter', 'Standard', 50, '', 820, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 820, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 2.5mm        6ft GI MESH'),
(555, 14, '1 x 1 x 3mm        3ft GI MESH', 'per_meter', 'Standard', 50, '', 430, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 430, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        3ft GI MESH'),
(556, 14, '1 x 1 x 3mm        4ft GI MESH', 'per_meter', 'Standard', 50, '', 570, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 570, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        4ft GI MESH'),
(557, 14, '1 x 1 x 3mm        5ft GI MESH', 'per_meter', 'Standard', 50, '', 740, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 740, 'per_meter', NULL, NULL, NULL, NULL, '1 x 1 x 3mm        5ft GI MESH'),
(558, 14, '2 x 1 x 2.5mm         3ft GI MESH', 'per_meter', 'Standard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 350, 'per_meter', NULL, NULL, NULL, NULL, '2 x 1 x 2.5mm         3ft GI MESH'),
(559, 14, '2 x 1 x 2.5         4ft GI MESH', 'per_meter', 'Standard', 50, '', 400, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 400, 'per_meter', NULL, NULL, NULL, NULL, '2 x 1 x 2.5         4ft GI MESH'),
(560, 14, '2 x 2 x 2.5mm         3ft GI MESH', 'per_meter', 'Standard', 50, '', 280, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 280, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         3ft GI MESH'),
(561, 14, '2 x 2 x 2.5mm         4ft GI MESH', 'per_meter', 'Standard', 50, '', 350, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 350, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm         4ft GI MESH'),
(562, 14, '2 x 2 x 2.5mm          5ft GI MESH', 'per_meter', 'Standard', 50, '', 420, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 420, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 2.5mm          5ft GI MESH'),
(563, 14, '2 x 2 x 3mm             3ft GI MESH', 'per_meter', 'Standard', 50, '', 320, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 320, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm             3ft GI MESH'),
(564, 14, '2 x 2 x 3mm            4ft GI MESH', 'per_meter', 'Standard', 50, '', 420, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 420, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            4ft GI MESH'),
(565, 14, '2 x 2 x 3mm            5ft GI MESH', 'per_meter', 'Standard', 50, '', 550, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 550, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            5ft GI MESH'),
(566, 14, '2 x 2 x 3mm            6ft GI MESH', 'per_meter', 'Standard', 50, '', 720, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 720, 'per_meter', NULL, NULL, NULL, NULL, '2 x 2 x 3mm            6ft GI MESH'),
(567, 14, '4ft 1mm roll', 'per_meter', 'Standard', 50, '', 1580, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1580, 'per_meter', NULL, NULL, NULL, NULL, '4ft 1mm roll'),
(568, 14, '4ft Frosted Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Polycarbonate'),
(569, 14, '4ft Clear Polycarbonate', 'per_meter', 'Standard', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '4ft Clear Polycarbonate'),
(570, 14, '4ft Crystal Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Crystal Polycarbonate'),
(571, 14, '4ft Water Brown Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Water Brown Polycarbonate'),
(572, 14, '4ft Frosted Brown Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Brown Polycarbonate'),
(573, 14, '4ft Frosted Blue Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Blue Polycarbonate'),
(574, 14, '4ft Frosted Green Polycarbonate', 'per_meter', 'Standard', 50, '', 1200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1200, 'per_meter', NULL, NULL, NULL, NULL, '4ft Frosted Green Polycarbonate'),
(575, 14, '5ft Frosted Polycarbonate', 'per_meter', 'Standard', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Frosted Polycarbonate'),
(576, 14, '5ft Clear Polycarbonate', 'per_meter', 'Standard', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Clear Polycarbonate'),
(577, 14, '5ft Water Brown Polycarbonate', 'per_meter', 'Standard', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Water Brown Polycarbonate'),
(578, 14, '5ft Frosted Brown Polycarbonate', 'per_meter', 'Standard', 50, '', 1500, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1500, 'per_meter', NULL, NULL, NULL, NULL, '5ft Frosted Brown Polycarbonate'),
(579, 14, '6ft Frosted Polycarbonate', 'per_meter', 'Standard', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '6ft Frosted Polycarbonate'),
(580, 14, '6ft Clear Polycarbonate', 'per_meter', 'Standard', 50, '', 1850, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 1850, 'per_meter', NULL, NULL, NULL, NULL, '6ft Clear Polycarbonate'),
(581, 14, '7ft Frosted Polycarbonate', 'per_meter', 'Standard', 50, '', 2200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 2200, 'per_meter', NULL, NULL, NULL, NULL, '7ft Frosted Polycarbonate'),
(582, 14, '7ft Clear Polycarbonate', 'per_meter', 'Standard', 50, '', 2200, NULL, '2026-10-14 16:18:49', 'UNASSIGNED', 26, NULL, 'Per Running Meter', NULL, NULL, 2200, 'per_meter', NULL, NULL, NULL, NULL, '7ft Clear Polycarbonate');

-- --------------------------------------------------------
-- Table structure for table `products1`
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
-- Table structure for table `products3`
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
-- Table structure for table `warehouse_locations`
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

-- Dumping data for table `warehouse_locations` (12 rows)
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

-- --------------------------------------------------------
-- Table structure for table `product_locations`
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

-- Dumping data for table `product_locations` (3 rows)
INSERT INTO `product_locations` (`id`, `product_id`, `location_id`, `location_code`, `quantity`, `updated_at`) VALUES
(1, 37, NULL, 'C2', 200, '2026-08-25 14:49:55'),
(2, 3, NULL, 'C2', 5, '2026-08-25 14:50:19'),
(3, 46, NULL, 'C2', 50, '2026-08-26 05:32:45');

-- --------------------------------------------------------
-- Table structure for table `product_variations`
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
-- Table structure for table `cut_pieces`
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
-- Table structure for table `purchase_invoices`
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

-- Dumping data for table `purchase_invoices` (3 rows)
INSERT INTO `purchase_invoices` (`id`, `invoice_number`, `invoice_date`, `supplier_name`, `total_amount`, `created_at`, `invoice_no`, `party_name`, `delivery_details`, `driver_name`, `vehicle_no`, `driver_contact`, `payment_terms`, `due_date`, `tax_rate`, `discount`, `net_amount`, `grand_total`) VALUES
(1, 'PINV-260825-326', '2026-08-25', 'JSW Steel Ltd', 150000, '2026-08-25 14:49:55', 'PINV-260825-326', 'JSW Steel Ltd', 'Material unloaded and inspected at primary warehouse.', 'Warehouse Logistics Driver', 'MH-12-TRUCK-01', 9876543210, NULL, NULL, 0, 0, 0, 177000),
(2, 'PINV-TEST-1787669419', '2026-08-25', 'Tata Bluescope Steel Ltd', 156000, '2026-08-25 14:50:19', 'PINV-TEST-1787669419', 'Tata Bluescope Steel Ltd', 'Delivered to yard', 'John Doe', 'MH-12-1234', 9876543210, NULL, NULL, 0, 0, 0, 156000),
(3, 'PINV-260826-115', '2026-08-26', 'JSW Steel Ltd', 1600, '2026-08-26 05:32:45', 'PINV-260826-115', 'JSW Steel Ltd', 'Material unloaded and inspected at primary warehouse.', 'Warehouse Logistics Driver', 'MH-12-TRUCK-01', 9876543210, NULL, NULL, 0, 0, 0, 1888);

-- --------------------------------------------------------
-- Table structure for table `purchase_items`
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

-- Dumping data for table `purchase_items` (3 rows)
INSERT INTO `purchase_items` (`id`, `invoice_id`, `product_id`, `quantity`, `rate`, `total`, `purchase_invoice_id`, `weight`, `mode`, `amount`, `additional_info`) VALUES
(1, 1, 37, 200, 780, 156000, 1, 11400, 'per_meter', 156000, ''),
(2, 2, 3, 5, 780, 3900, 2, 285, 'per_meter', 3900, 'Test Entry'),
(3, 3, 46, 50, 320, 16000, 3, 600, 'per_piece', 16000, '');

-- --------------------------------------------------------
-- Table structure for table `quotations`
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
  `followup_date` DATE DEFAULT NULL,
  `method` VARCHAR(100) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'pending',
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `quotations` (2 rows)
INSERT INTO `quotations` (`id`, `customer_id`, `quotation_number`, `quotation_date`, `total_amount`, `status`, `created_at`, `margin_percent`, `discount_percent`, `grand_total`, `followup_date`, `method`, `notes`, `created_by`) VALUES
(2, 2, 'QUO-1787668689', NULL, 36752.6, 'final', '2026-08-25 14:38:09', 5, 10, 34914.97, NULL, NULL, NULL, NULL),
(3, 2, 'QUO-1787723555', NULL, 35660, 'final', '2026-08-26 05:52:35', 0, 0, 35660, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------
-- Table structure for table `quotation_items`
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

-- Dumping data for table `quotation_items` (6 rows)
INSERT INTO `quotation_items` (`id`, `quotation_id`, `product_id`, `quantity`, `rate`, `total`, `base_price`, `adjustment`, `final_price`, `mode`, `amount`) VALUES
(2, 2, 37, 20, 780.13, 15602.6, 780, 0.13, 780.13, 'Per Meter', 15602.6),
(3, 2, 33, 30, 155, 4650, 155, 0, 155, 'Per Meter', 4650),
(4, 2, 45, 10, 1650, 16500, 1650, 0, 1650, 'Per Piece', 16500),
(5, 3, 32, 20, 78, 1560, 78, 0, 78, 'Per Meter', 1560),
(6, 3, 33, 12, 155, 1860, 155, 0, 155, 'Per Meter', 1860),
(7, 3, 5, 52, 620, 32240, 620, 0, 620, 'Per Piece', 32240);

-- --------------------------------------------------------
-- Table structure for table `quotation_followups`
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

-- Dumping data for table `quotation_followups` (2 rows)
INSERT INTO `quotation_followups` (`id`, `quotation_id`, `followup_date`, `method`, `notes`, `created_at`) VALUES
(1, 2, '2026-08-28', 'call', 'valid for 7 days', '2026-08-25 14:38:09'),
(2, 3, '2026-08-29', 'call', 'valid for 7 days', '2026-08-26 05:52:35');

-- --------------------------------------------------------
-- Table structure for table `sales_invoices`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `sales_invoices`;
CREATE TABLE IF NOT EXISTS `sales_invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(100) NOT NULL UNIQUE,
  `quotation_id` INT DEFAULT NULL,
  `customer_id` INT NOT NULL,
  `invoice_date` DATE DEFAULT NULL,
  `due_date` DATE DEFAULT NULL,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `margin_percent` DECIMAL(8,2) DEFAULT 0.00,
  `discount_percent` DECIMAL(8,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `payment_status` VARCHAR(50) DEFAULT 'unpaid',
  `payment_method` VARCHAR(50) DEFAULT 'cash',
  `notes` TEXT DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'active',
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `sales_invoice_items`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `sales_invoice_items`;
CREATE TABLE IF NOT EXISTS `sales_invoice_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `mode` VARCHAR(50) DEFAULT NULL,
  `quantity` DECIMAL(12,2) DEFAULT 0.00,
  `weight` DECIMAL(12,3) DEFAULT 0.000,
  `size` VARCHAR(100) DEFAULT NULL,
  `base_price` DECIMAL(12,2) DEFAULT 0.00,
  `adjustment` DECIMAL(12,2) DEFAULT 0.00,
  `final_price` DECIMAL(12,2) DEFAULT 0.00,
  `rate` DECIMAL(12,2) DEFAULT 0.00,
  `amount` DECIMAL(12,2) DEFAULT 0.00,
  `total` DECIMAL(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `stock_logs`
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

-- Dumping data for table `stock_logs` (53 rows)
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
(54, 5, 'OUT', 52, 'Quotation QUO-1787723555 Finalized', '2026-08-26 05:52:35');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
