# OM SAI Steel & Hardware — Team Software Guide

Welcome to the **Fabrication & Steel Inventory Management ERP**!  
This guide is designed to help your entire team (Admin, Sales, and Inventory/Warehouse staff) understand how the software works, how the modules connect, and how to use each screen in daily operations.

**Live Application URL:** `https://darkcyan-ape-454444.hostingersite.com/`

---

## 1. End-to-End Business Workflow

Every action in the software follows the real-world yard and billing flow—from buying steel from suppliers to delivering orders to customers:

```mermaid
flowchart LR
    A["1. Product Catalog<br/>(Categories & SKUs)"] --> B["2. Purchase Entry<br/>(Inward Supplier Bill)"]
    B --> C["3. Admin Approval<br/>(Verify & Stock-In)"]
    C --> D["4. Warehouse & Stock<br/>(Racks, Cut Pieces, Thresholds)"]
    D --> E["5. Client Quotation<br/>(Estimate & Pricing)"]
    E --> F["6. Sales Invoice<br/>(Final Bill & Stock-Out)"]
    D --> F
```

1. **Setup Products:** Define categories, sub-categories, SKUs, selling rates, and warehouse racks (or bulk import via Excel).
2. **Purchase Entry:** Inventory/Admin records incoming supplier bills. Stock does **not** increase yet.
3. **Admin Approval:** Admin reviews and approves the purchase entry. Stock automatically updates in the warehouse.
4. **Inventory & Cut-Pieces:** Track live quantities, length-wise pieces, open rolls/bundles in the Cut-Pieces Yard, and low-stock alerts.
5. **Quotations:** Sales creates customer estimates, adjusts rates/discounts, and shares printable quotes. *(Stock is not deducted on a quotation.)*
6. **Sales Invoices:** Convert an approved quotation into an invoice—or create a direct invoice. Stock is automatically deducted and logged.

---

## 2. Team Roles & What Each Person Can Access

The software uses **Role-Based Access Control (RBAC)**. Each team member only sees the menus relevant to their job:

| Role | Primary Responsibilities | Accessible Modules |
| :--- | :--- | :--- |
| **Admin** (`admin`) | Full system control, approvals, pricing, and staff management | Dashboard, Purchases & Approvals, Stock & Warehouse, Products & Categories, Quotations, Sales Invoices, Customers, Users, Notifications |
| **Sales** (`sales`) | Creating estimates, following up with clients, and billing | Quotations (Add / List / Edit / Convert), Sales Invoices (Create / List / Edit / Print) |
| **Inventory Manager** (`inventory_manager`) | Recording incoming stock, managing racks, cut pieces, and products | Purchases (Purchase Entry), Stock (Warehouse Locations, Stock List, Cut-Pieces Yard), Products (Add / Product List) |

> **Note:** Ask your Admin for your personal login email and password. If an account is disabled by the Admin, that user will be automatically logged out.

---

## 3. Daily Operations by Module

### A. Dashboard & Notifications (Admin)
- **4 Quick-Action Pipeline Cards:** Click **Quotation**, **Pending Order**, **Payment**, or **Price List & Inventory** to jump straight to those filtered lists.
- **Warehouse Inventory by Category:** Shows live unit counts and SKU totals across all material categories.
- **Conversion Analytics:** Tracks how many quotations are converting into paid invoices.
- **Notification Bell (Top-Right):** Alerts you to important events (such as low stock, pending purchase approvals, or price-updated quotations). You can mark notifications as read or dismiss them.

---

### B. Purchases (Stock-In Workflow)
1. **Purchase Entry (`Purchases > Purchase Entry`):**
   - Enter the supplier details, invoice number, date, and received items.
   - Assign the **Warehouse Location / Bay** where the material is being placed.
   - Save the entry—its status starts as **Pending**.
2. **Purchase Approvals (`Purchases > Purchase Approvals` — Admin Only):**
   - Admin reviews pending purchase bills.
   - Clicking **Approve** adds the purchased quantities into live stock, updates warehouse bay occupancy, and records an entry in the stock audit log.

---

### C. Inventory & Warehouse Management
- **Stock List (`Stock > Stock List`):**
  - View live stock quantities for every product.
  - **Low Stock Alerts:** Items that fall below their configured stock threshold (default `50`) are highlighted so you know when to reorder.
  - **Stock History:** Click to inspect the audit trail of every stock-in, stock-out, and manual adjustment.
  - **Length-Wise Stock:** Structural items (e.g., *Angle, I-Beam, Flat & S/R Bars*) support length-wise tracking and `per_foot` calculations.
- **Warehouse Locations (`Stock > Warehouse Locations`):**
  - Manage physical racks, bays, and yards.
  - **Search by Material:** Type any product name in the search bar to immediately find which rack/bay holds it.
  - **Occupancy Status:**
    - **EMPTY:** 0 units stored.
    - **PARTIAL:** Space still available (1%–99% full).
    - **OCCUPIED:** Bay is at full capacity.
- **Cut-Pieces Yard (`Stock > Cut-Pieces Yard`):**
  - Tracks leftover off-cuts and open bundles/rolls (e.g., remaining meters on an opened wire mesh roll) so staff use remnants first instead of opening a fresh sealed bundle.

---

### D. Products & Categories
- **Categories (`Products > Categories`):** Organize materials into main categories and sub-categories.
- **Add / Edit Product (`Products > Add Product`):** Set product code/SKU, unit type (Piece, Bundle, Meter, Kg, Per Foot), base price, threshold, and warehouse location.
- **Bulk Excel Import & Bulk Price Update:** Import product catalogs from Excel spreadsheets or update prices across multiple items at once.

---

### E. Quotations (Estimates)
- **Create Quotation (`Quotation > Add Quotation`):**
  - Search and select an existing customer, or use **Quick Add Customer** right inside the form.
  - Add material rows using the searchable dropdown.
  - **Reorder Rows:** Use the **Move Up / Move Down** controls to arrange line items in the exact order the client wants to see.
  - **Flexible Pricing:** Edit the unit rate directly, switch unit modes (e.g., `Per Bundle`, `Per Meter`, `Per Piece`, `Per Foot`), and apply a **Discount (in ₹)**.
  - **Unit-Rate / Unit-Price Modal:** Inspect or adjust detailed unit pricing breakdowns cleanly.
- **Price-Updated Quotation Alerts:**
  - If a product's catalog price changes *after* a quotation was created, the system flags the quotation so Sales knows to review or refresh prices before converting it to a bill.
- **Convert to Invoice:**
  - Once the client confirms, click **Convert to Invoice** from the Quotation View/List. All items and customer details carry over automatically.

---

### F. Sales Invoices (Billing & Stock-Out)
- **Create Invoice (`Invoices > Create Invoice`):**
  - Create a direct bill without a quotation, or edit an existing invoice.
  - Saving an invoice **automatically deducts** the sold quantities from stock.
- **Editing an Invoice:**
  - If you edit quantities or items on an existing invoice, the system safely **re-balances stock** (returns old quantities and deducts the new ones) and logs the change.
- **Payment & Delivery Tracking:**
  - Track whether each invoice is **Paid / Unpaid** and manage **Transport Charges** and printable receipts (`Print View`).

---

## 4. Special Features Built for Fabrication & Steel

### 1. Bundle & Meter Stock Allocator
When selling materials that come in sealed bundles/rolls (like Wire Mesh or Chainlink) by custom meter lengths:
- Open the **Bundle & Meter Allocator** on the line item.
- The software checks **open remnants in the Cut-Pieces Yard first**, calculates how many **fresh sealed bundles** need to be opened for the remaining meters, and tracks how much **remainder** goes back to the yard.
- If you add the same product on multiple rows in one invoice/quote, it tracks reservations across rows automatically.

### 2. Responsive Mobile & Tablet Ready
- The entire software works on **desktops, tablets, and mobile phones** with a collapsible mobile sidebar drawer and 2-row item cards (no awkward horizontal scrolling when adding invoice/quote lines on smaller screens).

---

## 5. Quick Tips for the Team

1. **Always check Stock & Cut-Pieces before quoting:** Look at the live `In Stock` badge and `Yard` location chip shown right under each item row while making a quotation or invoice.
2. **Don't skip Purchase Approval:** If newly received material isn't showing in Stock List, check with Admin to make sure the Purchase Entry has been **Approved**.
3. **Use the Search bars:** Both Warehouse Locations and Product/Quotation/Invoice lists have fast search & filters to find items, racks, or customer bills in seconds.
4. **Print / PDF:** Every Quotation and Sales Invoice has a clean print layout—use your browser's **Print > Save as PDF** option to send copies directly to clients on WhatsApp or email.
