# 📖 OM SAI STEEL & HARDWARE — USER MANUAL & TESTING GUIDE
**Version:** 1.0 (Ready for Client UAT / Testing)  
**System URL:** `http://localhost:8000/`  
**Application Scope:** Inventory Tracking, Purchase Replenishment, Cut-Pieces Management, and Sales Quotation Billing.

---

## 📑 TABLE OF CONTENTS
1. [System Access & Default Accounts](#1-system-access--default-accounts)
2. [Product Catalog & Stock Management](#2-product-catalog--stock-management)
3. [Quick Stock Adjustment & Audit Trail](#3-quick-stock-adjustment--audit-trail)
4. [Purchase Entry Workflow (Auto-Calculated Replenishment)](#4-purchase-entry-workflow)
5. [Purchase History & Invoice Printing](#5-purchase-history--invoice-printing)
6. [Quotation Creation & Live Billing Sidebar](#6-quotation-creation--live-billing-sidebar)
7. [Quotation Catalog (Card Grid ⊞ vs Table ☰)](#7-quotation-catalog)
8. [Quotation View & PDF Letterhead Printing](#8-quotation-view--pdf-printing)
9. [Cut-Pieces Yard (Leftover Management)](#9-cut-pieces-yard)
10. [End-to-End Client Test Checklist](#10-end-to-end-client-test-checklist)

---

## 1. System Access & Default Accounts

Open your web browser and navigate to: **`http://localhost:8000/`**

| Role | Username / Email | Password | Allowed Privileges |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `admin123` | Full access: Purchases, Stock Adjustments, Product Catalog, Quotations, Users. |
| **Sales** | `sales@example.com` | `sales123` | Quotations (Add/Edit/View/Print), Customer Directory, Product Catalog. |
| **Warehouse** | `warehouse@example.com` | `warehouse123` | Purchase Entry, Stock List, Warehouse Rack Locations, Cut-Pieces. |

---

## 2. Product Catalog & Stock Management
📍 **Navigation:** *Sidebar $\rightarrow$ Products $\rightarrow$ Product List* (`/src/views/products/productlist.php`)

### Key Features:
- **Visual Card Grid ⊞ (Default)**: View all 44+ imported steel and hardware items as visual product cards.
- **Card Information**:
  - **Brand & Category Tag**: (e.g. *JSW Steel*, *Tata Bluescope*, *EcoPro*, *GI Tubes*).
  - **Specs Box**: Size (e.g., `20x20x1.40mm`), Nominal Weight (`5.00 kg`), Calculation Mode (`per_meter`, `per_piece`, `per_foot`), Home Yard Rack (`Rack A1`, `Rack C2`).
  - **Live Stock Badge**: Shows current units in stock (e.g. `60 in stock` or `Out of Stock`).
  - **Price / Rate**: Displays the unified selling rate in Indian Rupees (e.g. `₹ 430.00 / Piece`).
- **View Switcher**: Click **`Table ☰`** to view a compact DataTables layout or **`Grid ⊞`** to return to cards. (Your preference is automatically saved).
- **Instant Search**: Type in the search box to filter products in real-time by name, brand, dimension, or rack.

---

## 3. Quick Stock Adjustment & Audit Trail
📍 **Navigation:** *Sidebar $\rightarrow$ Stock $\rightarrow$ Stock List* (`/src/views/inventory/stock_list.php`)

Use this tool to adjust physical stock counts following physical warehouse audits or breakages.

### Step-by-Step Instructions:
1. Locate the product in the Stock List table.
2. Click the **`⚡ Adjust`** button on the right side of the row.
3. In the popup modal:
   - Choose Action: **Add (+)**, **Deduct (-)**, or **Set Exact (=)**.
   - Enter the **Quantity**.
   - Select or update the **Storage Location** (e.g. `Rack A1`).
   - Enter a **Mandatory Reason / Remark** (e.g. *"Physical audit count verification"* or *"Damaged during transit"*).
4. Click **`Save Stock Adjustment`**.
5. The system immediately updates the stock and records an entry in the **Stock Audit Log**.

---

## 4. Purchase Entry Workflow
📍 **Navigation:** *Sidebar $\rightarrow$ Purchases $\rightarrow$ Purchase Entry* (`/src/views/purchases/purchase_entry.php`)

Follow the 10-step wizard to record incoming supplier shipments.

### ⚡ Smart Autofill Features:
- **Step 1 (Invoice & Supplier)**:
  - **Invoice Number**: Auto-generated (e.g. `PINV-260825-782`). Click **↻** to regenerate if needed.
  - **Invoice Date**: Automatically pre-filled with today's date.
  - **Supplier Suggestions**: Dropdown offers common steel mills (*JSW Steel, Tata Bluescope, EcoPro, Laxmi Tube Mills*).
  - Click **`Next: Select Category →`**.
- **Step 2 & 3 (Category & Sub-Category)**:
  - Click your desired Category (e.g. *GI & MS Pipes / Tubes*).
  - Click the Sub-Category (e.g. *GI Square Tubes*).
- **Step 4 (Product Selection)**:
  - Click on the product card to replenish. The system automatically reads its nominal weight, rate, and home warehouse rack.
- **Step 5 (Quantity Received)**:
  - Enter the quantity received (e.g., `50`).
  - **Option A (Express 1-Click Fast Forward)**: Click **`⚡ Auto-Fill All & Jump to Review →`**.
    - The system calculates Total Weight ($50 \times 5.0\text{ kg} = 250\text{ kg}$), Total Cost ($50 \times ₹430 = ₹21,500$), pre-selects the product's home rack, and jumps directly to Step 9!
  - **Option B (Step-by-Step)**:
    - **Step 6**: Verifies auto-calculated weight (editable if weighbridge ticket varies).
    - **Step 7**: Verifies auto-calculated cost & updates invoice total.
    - **Step 8**: Auto-highlights the **★ Product Home Location** (e.g. `Rack A1`).
- **Step 9 (Review & Confirm)**:
  - Review all details on the green summary card.
  - Click **`✔ Save & Confirm Purchase Entry`**.
- **Step 10 (Complete)**:
  - Stock is updated, selling price is unified across inventory, and a downloadable text invoice is generated.

---

## 5. Purchase History & Invoice Printing
📍 **Navigation:** *Sidebar $\rightarrow$ Purchases $\rightarrow$ Purchase History* (`/src/views/inventory/inventory.php`)

- View all logged purchase shipments with Invoice No, Supplier, Date, Product, Quantity, Total Weight, Unit Rate, and Total Cost.
- **Actions**:
  - ✏️ **Edit (`updatepurchase.php`)**: Modify purchase invoice items or delivery notes.
  - 🖨 **Print Invoice (`print_invoice.php`)**: Generates a clean printable invoice document.

---

## 6. Quotation Creation & Live Billing Sidebar
📍 **Navigation:** *Sidebar $\rightarrow$ Quotation $\rightarrow$ Add Quotation* (`/src/views/quotations/create_quotation.php`)

### Step-by-Step Instructions:
1. **Select / Search Customer**:
   - Choose an existing client (e.g. *Pramod Das - Cosmic Solutions*) or type a new one.
   - An info preview card instantly expands showing company, contact person, phone, and billing address.
2. **Add Products (Line Items)**:
   - Select a product from the dropdown. The system automatically fetches its **Calculation Mode**, **Master Rate**, **Current Stock**, and **Yard Rack Location**.
   - Enter **Quantity** (e.g. `10 pieces` or `50 feet`).
   - Enter optional **Adjustment (+/- ₹)** (e.g., `+10` for custom cuts or `-5` for volume discount).
   - Click **`+ Add Item`** to add more materials to the bill.
3. **Live Sticky Billing Sidebar (Right Column)**:
   - **Subtotal**: Live sum of all items.
   - **Margin %**: Add an overall profit margin (e.g. `10%`).
   - **Discount %**: Apply overall customer discount (e.g. `5%`).
   - **Grand Total**: Live grand total in Indian Rupees (`₹`).
4. **Follow-Up & Notes**:
   - Set a **Follow-up Date** (e.g. 7 days from now) and customer notes.
5. **Save Options**:
   - Click **`Save as Draft`** (keeps quotation open for revisions).
   - Click **`Finalize Quotation`** (locks pricing and prepares for customer dispatch).

---

## 7. Quotation Catalog (Cards ⊞ vs Table ☰)
📍 **Navigation:** *Sidebar $\rightarrow$ Quotation $\rightarrow$ Quotation List* (`/src/views/quotations/quotation_list.php`)

### Features:
- **Card Grid View ⊞ (Default)**:
  - **Quotation Header**: Distinct badge (`QTN-0002`) + Status Pill (`Final` / `Draft`).
  - **Customer Tile**: Customer Name, Company badge, and Click-to-call Phone number (`08767049312`).
  - **Value Tile**: Number of items, creation date, follow-up date, and Grand Total (`₹ 34,914.97`).
- **View Switcher**: Toggle between **`Cards ⊞`** and **`Table ☰`** view.
- **Live Search & Filter**:
  - Type any customer name, phone number, company, or quotation number to filter in real-time.
  - Filter by status: **All**, **Finalized**, or **Drafts**.
- **Action Buttons**:
  - 👁 **View Details**: Opens the full breakdown summary.
  - ✏️ **Edit**: Modifies line items and prices.
  - 🖨 **Print PDF**: Generates the formal customer quotation.
  - 🗑 **Delete**: Removes drafts.

---

## 8. Quotation View & PDF Letterhead Printing
📍 **Navigation:** *Click any Quotation Card or `QTN-XXXX` badge* (`/src/views/quotations/quotation_view.php`)

- Displays complete breakdown with Customer billing profile, line items table (Base Price, Adjustments, Final Price, Line Totals), terms, and Grand Total.
- Click **`Print`** to open **`quotation_print.php`** $\rightarrow$ formatted for letterhead with Om Sai Steel header, validity period, and signature lines. Click **`🖨 Print / Save as PDF`** to print or export.

---

## 9. Cut-Pieces Yard (Leftover Management)
📍 **Navigation:** *Sidebar $\rightarrow$ Stock $\rightarrow$ Cut-Pieces Yard* (`/src/views/inventory/cut_pieces.php`)

When full 20ft/6m pipes or sheets are cut for customer orders:
1. Log leftover cut-lengths (e.g. *GI Tube 20x20 - 4.5 feet leftover*).
2. Assign them to storage racks (e.g. `Rack C1`).
3. When creating new quotations, search cut-pieces first to minimize scrap and reduce material waste.

---

## 10. End-to-End Client Test Checklist

Run through this 5-minute test checklist to verify system operations:

- [ ] **Test 1: Browse Product Catalog**
  - Go to *Products $\rightarrow$ Product List*.
  - Switch between `Cards ⊞` and `Table ☰`. Search for `"JSW"` or `"EcoPro"`.
- [ ] **Test 2: Quick Adjust Stock**
  - Go to *Stock $\rightarrow$ Stock List*. Click `⚡ Adjust` on any product.
  - Add 10 units with remark `"Test Stock In"`. Confirm stock increment.
- [ ] **Test 3: Purchase Entry with 1-Click Fast Forward**
  - Go to *Purchases $\rightarrow$ Purchase Entry*.
  - Step 1: Select supplier. Step 2-4: Pick a product.
  - Step 5: Enter quantity `25` $\rightarrow$ Click `⚡ Auto-Fill All & Jump to Review →`.
  - Click `✔ Save & Confirm`. Check updated stock and *Purchase History*.
- [ ] **Test 4: Create Sales Quotation**
  - Go to *Quotation $\rightarrow$ Add Quotation*.
  - Select *Pramod Das*, add 2 products with different quantities and a 5% discount.
  - Click `Finalize Quotation`.
- [ ] **Test 5: View & Print Quotation**
  - Go to *Quotation $\rightarrow$ Quotation List*.
  - Locate the new card. Click `👁 View Details` $\rightarrow$ Click `Print` $\rightarrow$ Save as PDF.

---
*Developed for Om Sai Steel & Hardware | Cosmic Projects.*
