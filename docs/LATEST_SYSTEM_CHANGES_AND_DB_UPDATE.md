# System Updates, Feature Changelog & Database Migration Guide

> **Project:** Fabrication & Inventory Management Software  
> **Release Date:** October 2026  
> **Target Environments:** Local Development (SQLite) & Live Production (Hostinger MySQL/MariaDB)

---

## Table of Contents
1. [Overview of Recent Changes](#1-overview-of-recent-changes)
2. [Quotation & Sales Invoice Management Overhaul](#2-quotation--sales-invoice-management-overhaul)
3. [Bundle & Meter Stock Allocation System](#3-bundle--meter-stock-allocation-system)
4. [2-Row Responsive Line Items UI (Elimination of Side-Scrolling)](#4-2-row-responsive-line-items-ui-elimination-of-side-scrolling)
5. [Warehouse Locations: Dynamic Occupancy & Multi-Product Visibility](#5-warehouse-locations-dynamic-occupancy--multi-product-visibility)
6. [Database Schema Changes & Migration Guide](#6-database-schema-changes--migration-guide)
7. [How Your Team Can Update Their Databases](#7-how-your-team-can-update-their-databases)

---

## 1. Overview of Recent Changes
Over the recent development cycle, several core modules were overhauled to enhance operational speed, data consistency, and user experience:
- **Full Invoice & Quotation Lifecycle Editing:** Enabled complete modification of existing invoices and quotations with automated stock re-balancing.
- **Bundle & Meter Stock Allocator:** Solved the complex problem of selling cut meters from existing open bundles vs sealed bundles with live cross-row tracking.
- **Streamlined UI Without Horizontal Scroll:** Replaced wide, rigid item tables with responsive 2-row cards and removed unnecessary `+/- ADJ.` inputs from line items.
- **Accurate Warehouse Location Tracking:** Corrected faulty status logic (where 1% occupancy showed as "OCCUPIED") and made multi-product placement visible right in the location grid and table.
- **Universal Database Migration Tools:** Provided 1-click PHP and SQL scripts for seamless local and Hostinger live database updates.

---

## 2. Quotation & Sales Invoice Management Overhaul

### Key Files Modified / Created:
- `src/views/quotations/quotation_edit.php` (Completely revamped)
- `src/views/quotations/quotation_view.php` (Added Edit button)
- `src/views/invoices/invoice_edit.php` (Brand-new comprehensive sales invoice editor)
- `src/views/invoices/invoice_view.php` (Added Edit button)
- `src/views/invoices/invoice_list.php` (Added Edit action in Card & Table views)

### Features & Improvements:
- **Full Line-Item Editing:** Change customer, add/remove materials, adjust quantities, and change rates on the fly.
- **Stock Re-Balancing on Invoice Edit:** When an invoice is updated, previously deducted quantities are safely returned, new quantities are deducted, and an audit trail is logged to `stock_logs`.
- **Select2 Customer Search & AJAX Quick Modal:** Previews customer phone, company, address, and contact person; lets users create a customer without leaving the form.
- **Zero-Loss Print & DB Compatibility:** Updated records preserve accurate totals, taxes, transport charges, and discounts on print views (`quotation_print.php`, `invoice_view.php`).

---

## 3. Bundle & Meter Stock Allocation System

### Key Files Created / Modified:
- `api/get_bundle_meter_info.php` (API to link bundle and meter counterparts)
- `src/views/partials/bundle_meter_modal.php` (Allocator modal component)
- `database/database_schema.sql` (Added `cut_pieces` table)

### Features & Improvements:
- **Pairing Bundles with Meters:** Automatically correlates bundle products (e.g., `GI MESH 15m Bundle`) with meter products (`GI MESH (Per Meter)`).
- **Yard Piece Inventory (`cut_pieces`):** Tracks open rolls/bundles and their remaining meters in the yard racks.
- **Smart Allocation Calculator:**
  - When customer requests a custom length (e.g. 20m):
  - Uses existing open bundle in yard first (e.g. 10m).
  - Automatically calculates fresh bundles needed (e.g. 1 sealed bundle opened for remaining 10m).
  - Displays remainder left in yard (e.g. 5m remainder).
- **In-Memory Cross-Row Tracking:** If the user adds the same product across multiple lines in the same invoice or quotation, the modal automatically accounts for in-cart reservations before submitting.

---

## 4. 2-Row Responsive Line Items UI (Elimination of Side-Scrolling)

### Key Files Modified:
- `src/views/invoices/create_invoice.php`
- `src/views/invoices/invoice_edit.php`
- `src/views/quotations/create_quotation.php`
- `src/views/quotations/quotation_edit.php`

### Changes & Layout Structure:
1. **Removed `+/- ADJ.` Column:** The adjustment column was cluttering the line item view. Rate is now directly editable, while a hidden `adjustment = 0` is passed in the background to preserve backend schema compatibility.
2. **2-Row Responsive Card Structure:**
   - **Row 1:** Full-width Material/Product Select2 search dropdown + Delete action button.
   - **Row 1 Meta:** Stock badge (`In Stock: X`), Yard location chip (`Yard: Rack A1`), and the `Bundle & Meter Allocator` button/badge.
   - **Row 2 (4 Balanced Columns):**
     - `[Unit Mode]` (Auto-detected: Per Bundle, Per Meter, Per Piece, etc.)
     - `[Rate (₹)]` (Directly editable unit rate)
     - `[Quantity]` (Item quantity with out-of-stock warning)
     - `[Subtotal (₹)]` (Live automatic calculation)
3. **Zero Horizontal Scrollbar:** Fits cleanly on desktop screens, laptops, and mobile devices without any side-scrolling required.

---

## 5. Warehouse Locations: Dynamic Occupancy & Multi-Product Visibility

### Key Files Modified:
- `src/views/inventory/warehouse_locations.php`
- `api/get_locations.php`
- `api/approve_purchase_entry.php`
- `src/views/purchases/purchase_invoice_save.php`

### Problems Solved:
1. **Fix for 1% Occupancy Marked as "OCCUPIED":**
   - Previously, purchase entry scripts and seeded data hardcoded `status = 'occupied'`.
   - Locations with 500 capacity holding only 3 or 4 units (1% occupancy) displayed as "OCCUPIED" while bays with 63% displayed as "PARTIAL".
2. **Dynamic Status Logic Implemented:**
   - **`EMPTY`** (`Used = 0`): Gray badge (`bg-secondary`).
   - **`PARTIAL`** (`0 < Used < Capacity`, e.g. 1% to 99%): Warning Amber badge (`bg-warning text-dark`). Shows warehouse staff that space is available to place more inventory.
   - **`OCCUPIED`** (`Used >= Capacity`): Success Green badge (`bg-success`). Indicates the bay is full or at capacity.
3. **Multi-Product Visibility Column:**
   - Added a **"Stored Products (Multiple)"** column directly in the Warehouse Locations table.
   - Displays a count badge (`3 Products`, `5 Products`) and individual material names with quantities.
   - For bays with many products, a clickable `+X more products...` link opens the **Location Details Modal**.
4. **Enhanced Material Search:**
   - The search bar above the table now allows searching directly by **Material / Product Name** to quickly locate which rack a specific item is placed in.
5. **Ingestion Update:**
   - `approve_purchase_entry.php` and `purchase_invoice_save.php` now dynamically recalculate capacity and update status to `partial` or `occupied` appropriately when shipments arrive.

---

## 6. Database Schema Changes & Migration Guide

### 1. New Tables Added:
| Table Name | Purpose | Key Columns |
| :--- | :--- | :--- |
| `sales_invoices` | Stores sales invoices | `id`, `invoice_number`, `customer_id`, `invoice_date`, `total_amount`, `grand_total`, `payment_status`, `delivery_status`, `transport_charges`, `created_by` |
| `sales_invoice_items` | Line items for sales invoices | `id`, `invoice_id`, `product_id`, `mode`, `quantity`, `rate`, `base_price`, `adjustment`, `final_price`, `amount`, `total` |
| `cut_pieces` | Remnant meter lengths from open rolls/bundles | `id`, `product_id`, `original_length`, `remaining_length`, `quantity`, `location_code`, `notes` |
| `product_locations` | Specific quantity allocations per coordinate | `id`, `product_id`, `location_id`, `location_code`, `quantity`, `updated_at` |
| `warehouse_locations` | Storage coordinate definitions | `id`, `location_code`, `row_name`, `capacity`, `used_units`, `description`, `status` |

### 2. Columns Added to Existing Tables:
- **`products`**:
  - `location_code` (VARCHAR/TEXT, default 'UNASSIGNED')
  - `standard_size` (VARCHAR/TEXT)
  - `calculation_mode` (VARCHAR/TEXT, default 'per_piece')
  - `brand_name` (VARCHAR/TEXT)
- **`quotations`**:
  - `transport_charges` (DECIMAL/REAL, default 0)
  - `created_by` (INT/INTEGER)
  - `followup_date` (DATE)
  - `notes` (TEXT)
- **`quotation_items`**:
  - `base_price` (DECIMAL/REAL, default 0)
  - `adjustment` (DECIMAL/REAL, default 0)
  - `final_price` (DECIMAL/REAL, default 0)
  - `amount` (DECIMAL/REAL, default 0)
  - `mode` (VARCHAR/TEXT, default 'per_piece')
- **`purchase_invoices`**:
  - `approval_status` (VARCHAR/TEXT, default 'approved')
  - `payment_terms` (VARCHAR/TEXT)
  - `due_date` (DATE)
  - `tax_rate` (DECIMAL/REAL, default 0)
  - `discount` (DECIMAL/REAL, default 0)
  - `net_amount` (DECIMAL/REAL, default 0)

---

## 7. How Your Team Can Update Their Databases

We have provided two foolproof migration methods for both local and live environments:

### Method A: 1-Click Universal Tool (`update_database.php`)
This script automatically detects your database type (SQLite or MySQL/MariaDB), safely adds any missing tables/columns, seeds warehouse coordinates, and recalculates real stock without overwriting existing data.

- **Option 1 (Browser):**
  Navigate to:
  ```text
  http://localhost/update_database.php
  ```
  *(Or on live server: `https://your-domain.com/update_database.php`)*
- **Option 2 (Terminal CLI):**
  Run:
  ```bash
  php update_database.php
  ```

### Method B: Live Hostinger Import (`database/live_db_update.sql`)
For production updates directly inside Hostinger cPanel / phpMyAdmin:
1. Log into **Hostinger hPanel** &rarr; **Databases** &rarr; open **phpMyAdmin**.
2. Select your live database.
3. Click on the **Import** tab (or **SQL** tab).
4. Upload or paste the contents of `database/live_db_update.sql`.
5. Click **Go / Execute**.
6. The script uses safe idempotent statements and stored procedures to ensure zero downtime and no errors.

