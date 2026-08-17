# Comprehensive Project Audit & Remaining Tasks Document
**Project:** Fabrication, Hardware & Steel Supply ERP / Inventory Management System  
**Date:** August 2026  
**Status:** In Progress — Core foundation built, critical modules and integrations remaining

---

## 1. Executive Summary

This document provides a complete overview of the current system state, identifying all **remaining tasks, incomplete features, broken navigation links, and architectural gaps** across both the **Backend** and **Frontend**, cross-referenced against the Business Requirements Document (BRD) and UI standards.

```mermaid
pie title Project Completion Status
    "Completed Core Features" : 45
    "Backend Logic & APIs Remaining" : 25
    "Frontend Views & UI/UX Remaining" : 20
    "Bug Fixes & Broken Link Remediation" : 10
```

---

## 2. Backend: What is Left to be Done

### 2.1. Database Schema & Data Models
- [ ] **Subcategories Table Missing**:
  - *Current State*: Only `categories` and a legacy `category` table exist.
  - *Required*: Create a dedicated `subcategories` table (`id`, `category_id`, `subcategory_name`, `description`, `created_at`) with foreign key reference to `categories(category_id)` to fulfill the 3-Tier Hierarchy (BRD Section 2).
- [ ] **Legacy Tables Clean-up**:
  - `products1`, `products3`, and redundant `category` tables exist from earlier prototypes. They should be migrated/consolidated into the canonical `products` and `categories` tables.
- [ ] **Quotation Schema Column Uniformity**:
  - `quotations` table primary key is `id`, but `quotation_view.php` and `quotation_list.php` reference `quotation_id`. Column names need standard normalization or alias handling across all queries.
- [ ] **Product Batch Weights History**:
  - BRD Section 4 specifies tracking batch-to-batch weight fluctuations for Per Piece items. A `product_batches` or `batch_weight_logs` table is needed to record receipt batch weight histories.

---

### 2.2. Core Business Logic & Calculations
- [ ] **Cut-Piece Management Logic (BRD Section 4 - Method 2)**:
  - *Current State*: `cut_pieces` table exists and `quotation_save.php` logs entries, but there are no backend APIs to:
    - Search and select available cut pieces during sales or quotation creation.
    - Allocate or scrap remaining cut pieces.
    - Adjust stock quantities when standard lengths are cut down.
- [ ] **Product Variations Logic (BRD Section 4 - Method 3)**:
  - *Current State*: `product_variations` table exists in DB, but has no backend CRUD endpoints or calculation logic for pricing based on Length, Thickness, Color, and Size combinations.
- [ ] **Warehouse Stock Transfer & Relocation**:
  - *Required*: Backend endpoint to transfer inventory between warehouse locations (`location_code_from` to `location_code_to`) and automatically update `used_units` and location `status` (empty, partial, occupied).
- [ ] **Unified Pricing Audit Log**:
  - Track when product prices get updated upon new shipments (who updated it, old rate vs new rate, purchase invoice reference).

---

### 2.3. Missing API Endpoints & Backend Scripts
- [ ] **Category & Subcategory AJAX API**:
  - `api/get_categories.php`: Return hierarchical category + subcategory JSON.
  - `api/save_category.php` & `api/save_subcategory.php`: Persist new/edited categories and subcategories.
  - `api/delete_category.php`: Safe deletion with dependency check.
- [ ] **Customer Management Endpoints**:
  - `api/get_customer_list.php` or dedicated customer CRUD controller.
  - `api/update_customer.php` & `api/delete_customer.php`.
- [ ] **User Management Endpoints**:
  - Create `src/views/users/useredit.php` (or `api/update_user.php`) and `src/views/users/userdelete.php` (or `api/delete_user.php`).
- [ ] **Excel Import Modernization (`api/upload.php` & `api/import_excel.php`)**:
  - Currently writing into deprecated `products1` and `products3` tables.
  - Update to parse Excel sheets into the canonical `products` table, auto-linking or creating `categories` and `warehouse_locations`.
- [ ] **Dashboard Aggregation API / Query Backend**:
  - Replace static dummy figures in `public/index.php` with dynamic SQL aggregation queries for:
    - Total Purchase Due / Total Purchases.
    - Total Sales / Quotation Totals.
    - Active Users, Total Stock Items, and Warehouse Utilization Rate.
- [ ] **PDF & Document Generation**:
  - Fix `src/views/purchases/print_invoice.php` (fix autoload path and missing `ob_start()`).
  - Create `src/views/quotations/quotation_print.php` for generating professional quotation PDFs with company logo and terms.
- [ ] **Export to CSV / Excel API**:
  - Export handlers for stock lists, quotations, purchase history, and warehouse status.

---

### 2.4. Security & Authentication
- [ ] **Password Hashing Modernization**:
  - Replace legacy `md5()` password hashing in `src/views/users/adduser.php` and `public/login.php` with standard `password_hash($pwd, PASSWORD_DEFAULT)` and `password_verify()`.
- [ ] **Session & Role-Based Access Control (RBAC)**:
  - Centralize route-level permission checks (prevent unauthorized roles from directly hitting `/purchases/` or `/users/` URLs).

---

## 3. Frontend: What is Left to be Done

### 3.1. Broken Links & 404 URL Fixes

| Location / File | Element / Action | Current Broken Target | Correct Target |
| :--- | :--- | :--- | :--- |
| [sidebar.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/partials/sidebar.php#L561) | Sales -> Quotation List | `quotations/quotationlist.php` (static mockup) | `quotations/quotation_list.php` |
| [sidebar.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/partials/sidebar.php#L571) | Sales -> Follow-ups | `href="#"` (unlinked) | `quotations/followups.php` (to build) |
| [sidebar.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/partials/sidebar.php#L630-L638) | Finance Menu | `invoiceapproved.php`, `invoicereport.php` (missing) | Finance invoice view & reports |
| [inventory.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/inventory/inventory.php#L54) | "Add Invoice" Button | `purchase_entry.php` (relative 404) | `../purchases/purchase_entry.php` |
| [inventory.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/inventory/inventory.php#L158-L160) | Edit & Print Invoice | `updatepurchase.php`, `print_invoice.php` (404) | `../purchases/updatepurchase.php` |
| [create_quotation.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/quotations/create_quotation.php#L266) | Add Customer "+" Icon | `add_customer.php` (relative 404) | `../customers/add_customer.php` |
| [categorylist.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/products/categorylist.php#L169) | Delete Product Button | `delete_product.php` (relative 404) | `../../../api/delete_product.php` |
| [productlist.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/products/productlist.php#L127-L135) | View, Edit, Delete Icons | `href=""` (empty) | `product_card.php?id=...`, `update_product.php?id=...` |
| [userlists.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/users/userlists.php#L140-L141) | Edit & Delete User | `useredit.php`, `userdelete.php` (missing) | User edit modal / action endpoints |
| [addinventory.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/inventory/addinventory.php#L213) | Form Action | `action="purchase_invoice_save.php"` (404) | `../purchases/purchase_invoice_save.php` |

---

### 3.2. Incomplete Views & Static Templates to be Converted
- [ ] **Product Card ([product_card.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/products/product_card.php))**:
  - *Current State*: Displays hardcoded static text ("MS Channel", "Tata Steel", "120 Pieces").
  - *Required*: Fetch product by `$_GET['id']` from `products`, join `categories` and `warehouse_locations`, and dynamically populate specifications, available inventory, weight, and location.
- [ ] **Categories & Subcategories Manager ([categories.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/products/categories.php))**:
  - *Current State*: Uses an in-memory mock JavaScript array.
  - *Required*: Connect category/subcategory tree rendering to real AJAX endpoints for adding, editing, and deleting categories and subcategories.
- [ ] **Create Quotation Navbar Clean-up ([create_quotation.php](file:///c:/Users/ASUS/Downloads/Fabrication_%20Software/src/views/quotations/create_quotation.php))**:
  - Replace redundant hardcoded header (with broken flag dropdowns and mock user "John Doe") with `include __DIR__ . '/../partials/header.php';`.
- [ ] **Customer Management Pages**:
  - Create `src/views/customers/customer_list.php` to search, view, edit, and manage client profiles and order histories.
- [ ] **Quotation Follow-ups Dashboard**:
  - Create `src/views/quotations/followups.php` to display pending follow-ups, schedule reminders, and log call/meeting notes.
- [ ] **Cut-Pieces Stock Screen**:
  - Create a dedicated view for warehouse staff to see available cut pieces, lengths, and physical yard locations.

---

### 3.3. UI/UX & Design Consistency
- [ ] **Standardize Theme Palette**:
  - Ensure all pages use the unified Royal Blue (`#1F4A8F`) and Vibrant Orange (`#F97316`) theme established in `sidebar.php` and `index.php`.
- [ ] **Interactive Delete Modals**:
  - Replace native browser `confirm()` popups with SweetAlert2 modals across user list, product list, and quotation list.
- [ ] **Empty State Designs**:
  - Add polished empty-state illustrations/cards when tables (purchases, quotations, cut pieces) have 0 records.

---

## 4. BRD Feature Compliance Matrix

| BRD Requirement (Section) | Specification | Backend Status | Frontend Status | Overall Status |
| :--- | :--- | :---: | :---: | :---: |
| **3-Tier Hierarchy (Sec 2)** | Category > Subcategory > Product | ⚠️ Partial (No Subcategory table) | ⚠️ Partial (Static JS Mock) | 🟡 Incomplete |
| **Product Profile (Sec 3)** | Full specs, brand, grade, instructions | ✅ Schema ready | ⚠️ Partial (Form missing extra fields) | 🟡 Needs Sync |
| **Method 1: Per Piece (Sec 4)** | Single units + batch weight fluctuations | ⚠️ Partial (Batch history missing) | ✅ Supported in forms | 🟡 Needs Batch Log |
| **Method 2: Per Meter (Sec 4)** | Running meter + Cut-Piece tracking | ⚠️ Schema exists, logic partial | ❌ Missing Cut-Piece UI | 🟡 Incomplete |
| **Method 3: Per Foot (Sec 4)** | Custom lengths + product variations | ⚠️ Schema exists, logic missing | ❌ Missing Variation Selector | 🔴 Not Implemented |
| **Warehouse Locations (Sec 5)** | Multi-location yard layout & relocation | ✅ DB & API implemented | ✅ Interactive Grid built | 🟢 Functional (Needs Relocate UI) |
| **Restocking Flow (Sec 6)** | Guided step-by-step purchase entry | ✅ DB & Save scripts working | ✅ Form implemented | 🟢 Complete |
| **Unified Pricing Rule (Sec 7)** | Latest cost updates all warehouse stock | ✅ Implemented in purchase save | ✅ Reflected in product list | 🟢 Complete |
| **Product Card (Sec 8)** | Visual product detail profile card | ❌ Missing dynamic query | ⚠️ Static mockup | 🟡 Needs DB binding |
| **Quotation Lifecycle (Sec 9)** | Draft vs Final, stock deduction & logs | ✅ Completed in quotation_save | ✅ Quotation screens built | 🟢 Complete |

---

## 5. Recommended 4-Phase Implementation Roadmap

```mermaid
gantt
    title Implementation Roadmap
    dateFormat  YYYY-MM-DD
    section Phase 1: Foundation & Fixes
    Fix Broken Links & Relative Paths :p1_1, 2026-08-18, 2d
    Connect Dynamic Dashboard KPIs    :p1_2, after p1_1, 1d
    Dynamic Product Card              :p1_3, after p1_2, 1d
    section Phase 2: Category & Variations
    Subcategories DB & Dynamic API    :p2_1, after p1_3, 2d
    Product Variations Management     :p2_2, after p2_1, 2d
    section Phase 3: CRM & Logistics
    Customer List & Management        :p3_1, after p2_2, 2d
    Quotation Follow-ups Dashboard    :p3_2, after p3_1, 1d
    Cut-Pieces Yard Management        :p3_3, after p3_2, 2d
    section Phase 4: Reports & Polish
    PDF Generators (Invoice & Quote)  :p4_1, after p3_3, 2d
    Excel Import Modernization        :p4_2, after p4_1, 1d
    Finance Views & Role Security     :p4_3, after p4_2, 2d
```

### Phase 1: Immediate Stabilization & Quick Fixes
1. Fix all 10 broken navigation links and relative form action paths.
2. Connect `public/index.php` KPI cards and chart to dynamic database aggregation queries.
3. Make `product_card.php` load dynamic data from SQLite by `id`.
4. Fix PDF printing in `print_invoice.php`.

### Phase 2: Category Hierarchy & Variations
1. Add `subcategories` table and build dynamic CRUD in `api/` + `categories.php`.
2. Connect product variations (size, length, color, thickness) to the purchase entry and quotation flow.

### Phase 3: CRM, Cut-Pieces & Logistics
1. Build `customer_list.php` and customer edit/delete features.
2. Build `quotation_print.php` for generating professional quotation PDFs.
3. Build the Quotation Follow-ups dashboard (`followups.php`).
4. Build the Cut-Pieces stock viewing and allocation interface.

### Phase 4: Reports, Excel Import & Finance Role
1. Modernize Excel bulk import (`api/import_excel.php` / `api/upload.php`) to target canonical `products` table.
2. Create approved invoice and financial report views for the Finance role.
3. Upgrade password security to `password_hash()` across authentication points.
