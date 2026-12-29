-- Fresh Clean Export for Hostinger MySQL (Users preserved, all operational data cleared)
-- Generated: 2026-12-26 06:31:19

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `user_id` INT,
  `user_name` VARCHAR(150),
  `module` VARCHAR(100),
  `activity` VARCHAR(255),
  `previous_value` TEXT,
  `updated_value` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `category_id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `category_name` TEXT,
  `description` TEXT,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `category`;
CREATE TABLE `category` (
  `cid` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `category_name` TEXT,
  PRIMARY KEY (`cid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `name` TEXT,
  `phone` TEXT,
  `company` TEXT,
  `address` TEXT,
  `additional_info` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `contact_person` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cut_pieces`;
CREATE TABLE `cut_pieces` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_id` INT,
  `original_length` DOUBLE,
  `remaining_length` DOUBLE,
  `quantity` INT DEFAULT 1,
  `location_code` VARCHAR(191),
  `notes` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `followup_history`;
CREATE TABLE `followup_history` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `followup_id` INT,
  `quotation_id` INT,
  `user_id` INT,
  `user_name` VARCHAR(150),
  `previous_status` VARCHAR(50),
  `new_status` VARCHAR(50),
  `previous_date` VARCHAR(30),
  `new_date` VARCHAR(30),
  `remarks` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoice_return_items`;
CREATE TABLE `invoice_return_items` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `return_id` INT,
  `invoice_id` INT,
  `product_id` INT,
  `product_name` VARCHAR(255),
  `sold_qty` DOUBLE DEFAULT 0,
  `return_qty` DOUBLE DEFAULT 0,
  `location_code` VARCHAR(100),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoice_returns`;
CREATE TABLE `invoice_returns` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `return_number` VARCHAR(64),
  `invoice_id` INT,
  `customer_id` INT,
  `processed_by` INT,
  `processed_by_name` VARCHAR(150),
  `notes` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification_states`;
CREATE TABLE `notification_states` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `user_id` INT NOT NULL,
  `notif_key` VARCHAR(191) NOT NULL,
  `is_read` INT DEFAULT 0,
  `is_dismissed` INT DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_length_stock`;
CREATE TABLE `product_length_stock` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_id` INT NOT NULL,
  `length_label` VARCHAR(191) NOT NULL,
  `length_ft` DOUBLE DEFAULT 0,
  `weight_per_piece` DOUBLE DEFAULT 0,
  `rate` DOUBLE DEFAULT 0,
  `quantity` DOUBLE DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_locations`;
CREATE TABLE `product_locations` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_id` INT,
  `location_id` INT,
  `location_code` VARCHAR(191),
  `quantity` INT DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `grid_code` VARCHAR(191) DEFAULT '',
  `capacity` DOUBLE DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_variations`;
CREATE TABLE `product_variations` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_id` INT,
  `variation_name` TEXT,
  `length` TEXT,
  `thickness` TEXT,
  `size` TEXT,
  `color` TEXT,
  `rate` DOUBLE,
  `stock_quantity` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `product_id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `category_id` INT,
  `product_name` TEXT,
  `calculation_mode` TEXT,
  `brand_name` TEXT,
  `quantity` INT,
  `weight` TEXT,
  `rate` DOUBLE,
  `image` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `location_code` VARCHAR(191),
  `subcategory_id` INT,
  `quality_grade` TEXT,
  `standard_size` TEXT,
  `specifications` TEXT,
  `colour` TEXT,
  `base_price` DOUBLE,
  `price_unit` TEXT,
  `description` TEXT,
  `ordering_instructions` TEXT,
  `delivery_instructions` TEXT,
  `zone` TEXT,
  `size` TEXT,
  `grid_code` VARCHAR(191) DEFAULT '',
  `stock_threshold` INT DEFAULT 50,
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `products1`;
CREATE TABLE `products1` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_name` TEXT,
  `calculation_mode` TEXT,
  `weight` TEXT,
  `rate` DOUBLE,
  `category` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `products3`;
CREATE TABLE `products3` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_name` TEXT,
  `mode_of_calculation` TEXT,
  `price` DOUBLE,
  `quantity` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `purchase_invoices`;
CREATE TABLE `purchase_invoices` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `invoice_number` VARCHAR(191),
  `invoice_date` DATE,
  `supplier_name` TEXT,
  `total_amount` DOUBLE,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `invoice_no` TEXT,
  `party_name` TEXT,
  `delivery_details` TEXT,
  `driver_name` TEXT,
  `vehicle_no` TEXT,
  `driver_contact` TEXT,
  `payment_terms` TEXT,
  `due_date` DATE,
  `tax_rate` DOUBLE DEFAULT 0,
  `discount` DOUBLE DEFAULT 0,
  `net_amount` DOUBLE DEFAULT 0,
  `grand_total` DOUBLE DEFAULT 0,
  `approval_status` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `purchase_items`;
CREATE TABLE `purchase_items` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `invoice_id` INT,
  `product_id` INT,
  `quantity` INT,
  `rate` DOUBLE,
  `total` DOUBLE,
  `purchase_invoice_id` INT,
  `weight` DOUBLE DEFAULT 0,
  `mode` TEXT,
  `amount` DOUBLE DEFAULT 0,
  `additional_info` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `quotation_followups`;
CREATE TABLE `quotation_followups` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `quotation_id` INT,
  `followup_date` DATE,
  `method` TEXT,
  `notes` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `status` VARCHAR(50) DEFAULT 'Pending',
  `assigned_to` INT DEFAULT 0,
  `updated_at` DATETIME,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `quotation_items`;
CREATE TABLE `quotation_items` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `quotation_id` INT,
  `product_id` INT,
  `quantity` INT,
  `rate` DOUBLE,
  `total` DOUBLE,
  `base_price` DOUBLE,
  `adjustment` DOUBLE DEFAULT 0,
  `final_price` DOUBLE,
  `mode` TEXT,
  `amount` DOUBLE DEFAULT 0,
  `length_label` VARCHAR(191) DEFAULT NULL,
  `item_description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `quotations`;
CREATE TABLE `quotations` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `customer_id` INT,
  `quotation_number` VARCHAR(191),
  `quotation_date` DATE,
  `total_amount` DOUBLE,
  `status` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `margin_percent` DOUBLE DEFAULT 0,
  `discount_percent` DOUBLE DEFAULT 0,
  `grand_total` DOUBLE DEFAULT 0,
  `followup_date` DATE,
  `method` TEXT,
  `notes` TEXT,
  `created_by` INT,
  `transport_charges` DOUBLE DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sales_invoice_items`;
CREATE TABLE `sales_invoice_items` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `invoice_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `mode` VARCHAR(50) DEFAULT NULL,
  `quantity` TEXT,
  `weight` TEXT,
  `size` VARCHAR(100) DEFAULT NULL,
  `base_price` TEXT,
  `adjustment` TEXT,
  `final_price` TEXT,
  `rate` TEXT,
  `amount` TEXT,
  `total` TEXT,
  `length_label` VARCHAR(191) DEFAULT NULL,
  `item_description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sales_invoices`;
CREATE TABLE `sales_invoices` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `invoice_number` VARCHAR(100) NOT NULL,
  `quotation_id` INT DEFAULT NULL,
  `customer_id` INT NOT NULL,
  `invoice_date` DATE DEFAULT CURRENT_DATE,
  `due_date` DATE DEFAULT NULL,
  `total_amount` TEXT,
  `margin_percent` TEXT,
  `discount_percent` TEXT,
  `grand_total` TEXT,
  `payment_status` VARCHAR(50) DEFAULT 'unpaid',
  `payment_method` VARCHAR(50) DEFAULT 'cash',
  `notes` TEXT,
  `status` VARCHAR(50) DEFAULT 'active',
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `delivery_status` TEXT,
  `transport_charges` DOUBLE DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `stock_logs`;
CREATE TABLE `stock_logs` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `product_id` INT,
  `stock_type` TEXT,
  `quantity` INT,
  `remarks` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subcategories`;
CREATE TABLE `subcategories` (
  `subcategory_id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `category_id` INT,
  `subcategory_name` TEXT,
  `description` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`subcategory_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `email` VARCHAR(191),
  `password` TEXT,
  `role` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `user_code` VARCHAR(191),
  `name` TEXT,
  `status` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `warehouse_grids`;
CREATE TABLE `warehouse_grids` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `location_code` VARCHAR(191) NOT NULL,
  `grid_code` VARCHAR(191) NOT NULL,
  `capacity` INT DEFAULT 500,
  `used_units` DOUBLE DEFAULT 0,
  `status` TEXT,
  `description` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `warehouse_locations`;
CREATE TABLE `warehouse_locations` (
  `id` INT NOT NULL AUTO_INCREMENT NOT NULL,
  `location_code` VARCHAR(191),
  `row_name` TEXT,
  `capacity` INT DEFAULT 500,
  `used_units` INT DEFAULT 0,
  `description` TEXT,
  `status` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`, `user_code`, `name`, `status`) VALUES ('1', 'admin@example.com', '0192023a7bbd73250516f069df18b500', 'admin', '2026-07-23 05:16:01', 'adm', 'Admin', 'active');
INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`, `user_code`, `name`, `status`) VALUES ('1851', 'sales@omsai.com', 'd4f0091da16dbef3659f458103a8818c', 'sales', '2026-11-29 15:58:50', 'sls', 'Rahul Verma (Sales)', 'active');
INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`, `user_code`, `name`, `status`) VALUES ('1852', 'inventory@omsai.com', 'c9059aac6a3cf36beb159bbb27b3e658', 'inventory_manager', '2026-11-29 15:58:51', 'inv', 'Mahesh Joshi (Inventory)', 'active');

SET FOREIGN_KEY_CHECKS = 1;
