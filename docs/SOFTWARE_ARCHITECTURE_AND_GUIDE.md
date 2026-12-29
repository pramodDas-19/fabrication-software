# Om Sai Steel & Hardware — Fabrication ERP Software Architecture & Full Guide

> **Purpose of this document:** A complete technical and functional reference of the **Om Sai Steel & Hardware** ERP software (built for steel, pipes, tubes, roofing sheets, wire mesh, chainlink, gutters, hardware, and fabrication materials). You can share or upload this document directly to ChatGPT to explain the entire system structure, database, pages, APIs, calculation logic, and workflows.

---

## 1. Tech Stack & Runtime Architecture

- **Backend:** PHP 8.x (procedural + modular helper functions, session-based authentication)
- **Database:** SQLite (`fabrication_admin.db`) accessed through a custom MySQLi-compatible wrapper (`SQLiteDB` / `SQLiteResult` in `src/config/db.php`) backed by PDO SQLite
- **Timezone:** `Asia/Kolkata` (IST, UTC+5:30) configured in `src/config/db.php`; SQLite `DEFAULT CURRENT_TIMESTAMP` UTC timestamps are converted to IST on display
- **Frontend:** HTML5, CSS3, Bootstrap 5, jQuery 3.6, Select2, DataTables, FontAwesome, SweetAlert2
- **Shared Frontend Helpers:**
  - `public/assets/js/smart_product_search.js` — Normalized dimension & multi-keyword search (`1x1x2` ↔ `1 x 1 x 2`), relevance sorting, and recent product memory (`localStorage`)
  - `public/assets/js/draft_guard.js` — Unsaved-changes guard modal & browser `localStorage` draft recovery for Quotations and Invoices
- **Server:** PHP built-in or Apache/Nginx serving project root (`localhost:8000`)

---

## 2. Folder Structure

```text
Fabrication_ Software/
├── public/                     # Entry point (index.php, login, dashboard), static assets (css/js/img)
│   └── assets/
│       ├── css/                # style.css, responsive.css, bootstrap, select2, fontawesome
│       └── js/                 # smart_product_search.js, draft_guard.js, script.js
├── src/
│   ├── config/                 # Database & shared domain helpers
│   │   ├── db.php              # SQLiteDB PDO wrapper, IST timezone, connection ($conn)
│   │   ├── length_stock_helper.php     # Length-wise stock, calculation_mode helpers, price-change detection, suggested products
│   │   ├── cut_piece_helper.php        # Cut-piece / open bundle yard helpers
│   │   ├── erp_enhancements_helper.php # Activity logging (logActivity), return & followup tables
│   │   └── migrate_warehouse_grids.php # Warehouse grid migration helper
│   └── views/                  # All UI pages grouped by module
│       ├── partials/           # head.php, header.php (bell notifications), sidebar.php, footer_scripts.php, bundle_meter_modal.php
│       ├── products/           # Catalog, Categories, Subcategories, Add/Edit Product
│       ├── purchases/          # Purchase Entry (staff) & PIN-protected Purchase Approvals (admin)
│       ├── inventory/          # Stock List, Warehouse Locations, Cut-Piece Yard
│       ├── quotations/         # Create, Edit, List, View, Print PDF, Convert to Invoice
│       ├── invoices/           # Create, Edit, List, View, Print PDF, Sales Returns
│       ├── followups/          # Quotation Follow-Ups & WhatsApp integration
│       ├── customers/          # Customer management
│       └── users/              # User management & Activity Logs
├── api/                        # JSON/AJAX endpoints called by frontend views
├── docs/                       # System documentation
└── fabrication_admin.db        # SQLite database
```

---

## 3. User Roles & Permissions

| Role | Access Scope |
|---|---|
| **`admin`** | Full access: Dashboard, Products, Purchases, PIN-protected Purchase Approvals (including editing already-approved purchases), Stock, Warehouse Locations, Cut-Pieces, Quotations, Invoices, Returns, Follow-Ups, Customers, Users, Activity Logs, All Notifications |
| **`sales`** | Quotations (Create/Edit/View/Print/Convert), Invoices (Create/Edit/View/Print/Return), Follow-Ups, Customers, Stock/Product lookup, Sales Notifications (Price Updates, Follow-Ups, Unpaid/Overdue Invoices) |
| **`inventory` / `inventory_manager`** | Purchase Entry (submits as `pending_approval` — cannot self-approve or see supplier pricing in stock history), Stock List, Warehouse Locations, Cut-Pieces, Products, Inventory Notifications |

---

## 4. Database Schema (`fabrication_admin.db`)

### Core Catalog & Stock Tables
- **`categories`** (`category_id`, `category_name`): 18 main steel/hardware categories.
- **`subcategories`** (`subcategory_id`, `category_id`, `subcategory_name`): Subcategories under each category.
- **`products`** (`product_id`, `category_id`, `subcategory_id`, `product_name`, `calculation_mode`, `weight`, `size`, `standard_size`, `rate`, `base_price`, `bundle_rate`, `quantity`, `stock_threshold`, `location_code`, `grid_code`, `brand_name`, `description`):
  - `rate` = primary selling/purchase rate (per kg, per piece, per foot, per meter, or per bundle).
  - `bundle_rate` = full bundle/roll price for dual-mode `per_meter` products (e.g., GI Welded Mesh 15m bundle, Zemboo 10m roll).
- **`product_length_stock`** (`id`, `product_id`, `length_label`, `length_ft`, `weight_per_piece`, `rate`, `quantity`):
  - Tracks stock, unit weight, and rate **per length** (e.g. `18 ft` vs `20 ft` for MS Flats/Angles/Channels, `8 ft`–`24 ft` for Roofing Sheets, `9 ft`–`13 ft` for Bright Polish Bars).
  - `products.quantity` stays synced to the sum of its length buckets when length buckets exist.
- **`warehouse_locations`** (`id`, `location_code`, `row_name`, `capacity`, `used_units`, `status`) & **`warehouse_grids`**: Rack/yard locations (`A1`–`A4`, `B1`–`B4`, `C1`–`C4`).
- **`product_locations`** (`id`, `product_id`, `location_code`, `grid_code`, `quantity`, `capacity`, `updated_at`): Tracks how much stock of each product is stored in each warehouse location.
- **`cut_pieces`** (`id`, `product_id`, `original_length`, `remaining_length`, `quantity`, `location_code`, `notes`, `created_at`): Tracks **open/cut rolls & bundles** in the Yard for `per_meter` products.
- **`stock_logs`** (`id`, `product_id`, `stock_type`, `quantity`, `remarks`, `created_at`): Full audit trail (`IN`, `OUT`, `RETURN_IN`, `STOCK_ADJUST_IN`, `STOCK_ADJUST_OUT`, `CUT_PIECE_IN`, `CUT_PIECE_OUT`, `CUT_PIECE_SCRAP`).

### Purchasing Tables
- **`purchase_invoices`** (`id`, `invoice_number`, `invoice_date`, `supplier_name`, `delivery_details`, `driver_name`, `vehicle_number`, `driver_contact`, `total_amount`, `grand_total`, `approval_status` [`pending_approval` | `approved` | `rejected`], `created_at`)
- **`purchase_items`** (`id`, `purchase_invoice_id`, `invoice_id`, `product_id`, `mode`, `quantity`, `weight`, `rate`, `amount`, `total`, `additional_info` JSON storing `storage_location`, `storage_grid`, `length_label`, `bundle_meters`, `bundle_rate`, `notes`)

### Sales, Quotations, Follow-Ups & Returns Tables
- **`customers`** (`id`, `name`, `company`, `phone`, `contact_person`, `address`, `additional_info`)
- **`quotations`** (`id`, `quotation_number`, `customer_id`, `total_amount`, `margin_percent`, `discount_percent`, `transport_charges`, `grand_total`, `status` [`draft` | `final` | `converted`], `notes`, `created_by`, `created_at`)
- **`quotation_items`** (`id`, `quotation_id`, `product_id`, `mode`, `length_label`, `sell_by`, `item_description`, `quantity`, `base_price`, `adjustment`, `final_price`, `rate`, `total`, `amount`)
- **`quotation_followups`** (`id`, `quotation_id`, `followup_date`, `method`, `status`, `notes`) & **`followup_history`**
- **`sales_invoices`** (`id`, `invoice_number`, `quotation_id`, `customer_id`, `invoice_date`, `due_date`, `total_amount`, `margin_percent`, `discount_percent`, `transport_charges`, `grand_total`, `payment_status`, `delivery_status`, `payment_method`, `notes`, `created_by`, `created_at`)
- **`sales_invoice_items`** (`id`, `invoice_id`, `product_id`, `mode`, `length_label`, `sell_by`, `item_description`, `quantity`, `weight`, `size`, `base_price`, `adjustment`, `final_price`, `rate`, `amount`, `total`)
- **`invoice_returns`** & **`invoice_return_items`**: Sales return headers and returned item quantities/locations.

### System & Audit Tables
- **`users`** (`id`, `name`, `user_code`, `email`, `password`, `role`, `status`)
- **`activity_logs`** (`id`, `user_id`, `user_name`, `module`, `activity`, `previous_value`, `updated_value`, `created_at`)
- **`notification_states`** (`id`, `user_id`, `notif_key`, `is_read`, `is_dismissed`, `updated_at`)

---

## 5. The 5 Pricing & Calculation Modes

| Mode | Used For | Purchase Formula | Quotation / Invoice Formula | Stock Tracking |
|---|---|---|---|---|
| **`weight_x_cost`** | Angle, I-Beam, Flat, Channels, GP/MS Tubes, CRC Pipes, MS Pipes OD, GI Pipes, MS/CRC Sheets | `Qty × Unit Weight (kg) × Rate/kg` | `Unit Rate = Rate/kg × Unit Weight`; `Subtotal = Unit Rate × Qty` | Length-wise (`18 ft`, `20 ft`) for `A.I.f.b`, total pcs otherwise |
| **`per_piece`** | Hardware, Euro Guard Gutters, Aluminium Sheets, GI Sheets, Ecopro Panels, Bright Polish Bars, Gate Channels | `Qty × Piece Rate` | `Subtotal = Rate × Qty` | Per-piece (plus length info `9 ft`–`13 ft` for Polish Bars) |
| **`per_foot`** | Roofing Sheets (Georoof, JSW, TATA, UPVC Bamboo, Polycarbonate AC/Compact) | `Qty × Length (ft) × Rate/ft` | `Unit Rate = Rate/ft × Selected Length (ft)`; `Subtotal = Unit Rate × Qty` | Length-wise (`6 ft`–`24 ft` in `product_length_stock`) |
| **`per_bundle`** | GI Chainlink (15m), Multiwall Polycarbonate (11.5m), Zemboo kbh clear (7m), zemboo JT PPPE roll (50m) | `Qty × Bundle Rate` *(shows `Meters/Bdl` box for reference)* | `Subtotal = Bundle Rate × Qty` (bundle-only, no meter cutting) | Full sealed bundles |
| **`per_meter`** | GI Welded Mesh (15m), Polycarbonate Rolls, Red Roll & Aluminium Coil, Zemboo & Z Lock Tapes (10m) | If `Bundle/Roll ₹ > 0`: `Qty × Bundle/Roll ₹`; else `Qty × Meters/Bdl × Meter ₹` | **Sell By** selector: `Meter (₹rate/m)` or `Full Bundle/Roll (₹bundle_rate)`. Loose meters use **Bundle & Meter Stock Allocator** (`cut_pieces`) | Full bundles in `products.quantity` + open/cut remainders in `cut_pieces` |

---

## 6. Pages & Modules (`src/views/`)

### Dashboard (`public/index.php`)
- KPI cards (total products, low-stock alerts, pending approvals, quotation/invoice totals), charts, and quick navigation.

### Products (`src/views/products/`)
- `productlist.php` — Searchable/filterable catalog (Card Grid & Table view), bulk price update, bulk delete, smart search.
- `add_product.php` — Create a new product with category, subcategory, calculation mode, weight/size, rate, and initial location.
- `product_card.php` — View/edit full product details, length variants, and pricing.
- `categories.php` / `categorylist.php` — Manage categories and subcategories.
- `addproductexcel.php` — Bulk Excel/CSV import.

### Purchases (`src/views/purchases/`)
- `purchase_entry.php` — 3-step Purchase Entry wizard (Invoice Details → Add Products with length/meters-per-bundle/location → Review & Submit for Admin Approval).
- `purchase_approvals.php` — Admin-only PIN-protected screen (`Pending Approval` & `Approved/Rejected History`). Admin can review/edit quantities, lengths, unit weights, `Meter ₹`, `Bundle/Roll ₹`, and locations before committing stock, **and can edit already-approved purchase invoices** (which reverses old stock and commits updated stock atomically).
- `print_invoice.php` — Printable purchase invoice.

### Stock & Warehouse (`src/views/inventory/`)
- `stock_list.php` — Category-wise live stock table showing location badges, length-wise stock pills (including negative/backorder tracking), dual `₹/m` and `₹/bdl` prices, quick stock adjustment modal, and per-product **History** modal (purchases + `stock_logs`).
- `warehouse_locations.php` — Manage racks (`A1`–`C4`), capacity, and per-location product quantities.
- `cut_pieces.php` — Manage open/cut bundles & rolls in the Yard, mark remainders as used or scrap.

### Quotations (`src/views/quotations/`)
- `create_quotation.php` — Create quotation with smart Select2 product search, `⚡ Recent & Most Used` chips & dropdown group, length & `Sell By` selectors, transport + 18% GST, discount, follow-up date, and `Save as Draft` / `Save Final`.
- `quotation_edit.php` — Mirrors `create_quotation.php` with pre-loaded items, inline **Price Updated** alerts, and row reordering.
- `quotation_list.php` — Cards & Table view with search, status filter (`Drafts`, `Final`, `Converted`), and WhatsApp/Print/Convert actions.
- `quotation_view.php` — Detailed quotation summary, automatic **Price Updated Alert** (`Update Quotation to Latest Prices` button), WhatsApp share button, and Convert to Invoice button.
- `quotation_print.php` — Print/PDF layout formatted for 20 items on Page 1 with Bank Details + QR Code (left), Stamp & Signature (middle), and Totals (right).
- `quotation_convert_to_invoice.php` — Converts an unconverted quotation into a Sales Invoice and deducts stock.

### Invoices & Returns (`src/views/invoices/`)
- `create_invoice.php` & `invoice_edit.php` — Direct invoice creation and editing with length-wise stock deduction and **Bundle & Meter Stock Allocator** (`src/views/partials/bundle_meter_modal.php`) for cutting specific open bundles or opening new sealed bundles.
- `invoice_list.php`, `invoice_view.php`, `invoice_print.php` — Manage, view, WhatsApp-share, and print/PDF sales invoices.
- `invoice_return.php` — Process customer returns back to a selected warehouse location, crediting `product_length_stock` (when length-based) + `products.quantity` + `product_locations` and logging `RETURN_IN` in `stock_logs`.

### Follow-Ups, Customers, Users & Audit
- `src/views/followups/followup_list.php` — Track Today, Overdue, Upcoming, and Hot Leads with status updates and direct WhatsApp follow-up templates.
- `src/views/customers/` (`customer_list.php`, `add_customer.php`, `customer_edit.php`) — Customer directory.
- `src/views/users/` (`userlists.php`, `adduser.php`, `useredit.php`, `activity_logs.php`) — Staff accounts and full IST **Activity Logs** across all modules.

---

## 7. API Endpoints (`api/`)

| Endpoint | Purpose |
|---|---|
| `get_products_by_category.php` | Returns all products with `bundle_rate`, length stock map, and `suggested_ids` |
| `save_purchase_entry.php` | Saves Purchase Entry (`pending_approval` or `approved`) with `bundle_meters` & `bundle_rate` |
| `approve_purchase_entry.php` | PIN verify/lock, `approve`, `reject`, and `edit_approved` (atomic reversal + re-commit) |
| `get_bundle_meter_info.php` | Returns sealed bundles, `bundle_rate`, `meter_rate`, `std_length`, and open `cut_pieces` units |
| `get_product_stock_history.php` | Returns product summary, length breakdown, purchase history, and `stock_logs` |
| `adjust_stock.php` | Manual stock adjustment (`STOCK_ADJUST_IN` / `STOCK_ADJUST_OUT`) |
| `get_notifications.php` | Generates role-filtered, IST-timestamped, newest-first notifications |
| `notification_action.php` | `mark_read`, `dismiss`, `mark_all_read`, `clear_all` |
| `followup_action.php` | Updates quotation follow-up status/date/notes and logs `followup_history` |
| `update_quotation_prices.php` | Updates a quotation's item rates to current live product prices |
| `save_full_product.php`, `update_full_product.php`, `delete_products.php`, `bulk_update_price.php` | Product CRUD and bulk pricing |
| `save_category.php`, `update_category.php`, `delete_category.php`, `save_subcategory.php`, `update_subcategory.php`, `delete_subcategory.php` | Category & Subcategory CRUD |
| `get_locations.php`, `save_location.php`, `update_location.php`, `delete_location.php` | Warehouse rack CRUD |
| `get_cut_pieces.php`, `save_cut_piece.php`, `use_cut_piece.php`, `delete_cut_piece.php` | Cut-Piece Yard management |
| `add_customer_ajax.php`, `get_customer.php`, `delete_customer.php`, `delete_customers.php` | Customer AJAX & CRUD |
| `sync_google_sheet.php`, `import_excel.php` | Spreadsheet sync/import utilities |

---

## 8. End-to-End Business Workflows

1. **Purchasing & Stock-In:**
   - Inventory staff submits **Purchase Entry** (`save_purchase_entry.php`) → status = `pending_approval`.
   - Admin opens **Purchase Approvals** (`purchase_approvals.php`), unlocks with 4-digit PIN, verifies/edits quantities, lengths, `Meter ₹`, `Bundle/Roll ₹`, and rack locations → **Confirm & Commit to Stock**.
   - Stock is added to `products`, `product_length_stock`, and `product_locations`; unified pricing updates `products.rate` & `products.bundle_rate`; `stock_logs` & `activity_logs` record the event.
   - Admin can later **Edit** any already-approved purchase invoice to correct mistakes (old stock is reversed and new stock is committed inside a single transaction).

2. **Quotation → Follow-Up → Invoice:**
   - Sales/Admin creates a **Quotation** (`create_quotation.php`) using smart search & recent suggestions, prints/sends via WhatsApp, and tracks **Follow-Ups** (`followup_list.php`).
   - If product prices change before conversion, `quotation_view.php` alerts the user with a 1-click **Update Quotation to Latest Prices** button.
   - Clicking **Convert to Invoice** (or creating a **Direct Invoice**) deducts length-specific stock or full bundles; for loose-meter cuts on `per_meter` products, the **Bundle & Meter Stock Allocator** deducts from a specific open bundle in `cut_pieces` or opens a fresh sealed bundle and transfers the remainder to the Cut-Piece Yard.

3. **Returns, Notifications & Audit Trail:**
   - **Invoice Return** (`invoice_return.php`) credits returned quantities back to `product_length_stock`, `products.quantity`, and the selected warehouse location, recording `RETURN_IN` in **Stock History**.
   - **Notifications** (`header.php` + `get_notifications.php`) poll every 15 seconds, sort newest real-time events to the top in IST, and link directly to the target page.
   - **Activity Logs** (`activity_logs.php`) record employee actions across Products, Purchases, Quotations, Invoices, Returns, Follow-Ups, and Locations in IST.
