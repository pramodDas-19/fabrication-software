# Comprehensive System Workflow & Module Analysis

> **Project:** OM SAI Steel & Fabrication ERP / Inventory System  
> **Architecture:** PHP, SQLite (Local Dev) / MySQL 5.7+ (Hostinger Production), Bootstrap 5, jQuery, Select2  
> **Scope:** End-to-End Workflow Analysis of All Core Business Modules

---

## Executive Summary & System Flow

```mermaid
flowchart TD
    subgraph Master["1. Masters & Settings"]
        CAT[Categories & Subcategories] --> PROD[Products Master & Modes]
        LOC[Warehouse Coordinates Rack/Bay] --> PROD
        CUST[Customer Database]
    end

    subgraph Procure["2. Procurement & Ingestion"]
        P_ENTRY[Purchase Entry Invoice Entry] --> P_APP[Purchase Approval Admin Gate]
        P_APP -->|Stock IN| S_LOGS[Stock Logs Audit Trail]
        P_APP -->|Stock & Unified Price| PROD
        P_APP -->|Placement| LOC
    end

    subgraph Storage["3. Inventory & Yard Management"]
        S_LOGS --> STOCK[Live Stock Aggregations]
        STOCK --> ADJ[Adjust Stock Manual Audit / Found / Loss]
        STOCK --> CUT[Cut-Pieces Remnant Yard]
    end

    subgraph Sales["4. Quotation & Sales Pipeline"]
        CUST --> QUOTE[Quotation Generator]
        PROD -->|Rate & Stock| QUOTE
        CUT -->|Remnant First| ALLOC[Bundle & Meter Allocator]
        ALLOC --> QUOTE
        QUOTE -->|Negotiation & Follow-up| Q_CONV{Customer Approved?}
        Q_CONV -->|1-Click Convert| INV[Sales Invoice Generator]
        ALLOC --> INV
        INV -->|Stock OUT| S_LOGS
        INV -->|Delivery & Payment| DISPATCH[Dispatch & Delivery Status]
    end
```

---

## Module 1: Product & Master Catalog

### Purpose
Acts as the central repository for all raw fabrication materials, hardware supplies, measurements, and selling rates.

### Data Model & Calculation Modes
Fabrication materials require distinct pricing and billing models configured per product:
1. **`per_piece`**: Standard unit count (e.g. Anchor Fasteners, Base Plates).
2. **`per_bundle`**: Pre-packaged sealed rolls or bundles (e.g. 15m GI Mesh Roll, 6m Pipe Bundle).
3. **`per_meter`**: Linear length in meters.
4. **`per_foot`**: Linear length in feet (e.g. Georoof sheets, JSW profile sheets).
5. **`weight_x_cost`**: Structural steel channels, beams, and heavy pipes where `Subtotal = Quantity × Unit Weight (kg) × Rate/kg`.

### Key Workflows
1. **Product Creation (`add_product.php`, `save_product.php`)**:
   - Sets product name, category, brand, standard size, calculation mode, and unit weight.
   - Pre-assigns a default **Warehouse Location Coordinate** (e.g. `Rack A1`).
2. **Catalog & Card Views (`productlist.php`, `product_card.php`)**:
   - Provides quick search, category filtering, and visual cards displaying current stock, location, and selling rate.

---

## Module 2: Procurement & Ingestion (Purchase Invoices)

### Purpose
Handles incoming shipments from suppliers, reconciles supplier invoices, logs vehicle/driver details, and updates stock.

```mermaid
sequenceDiagram
    autonumber
    actor Staff as Inventory Staff
    actor Admin as Administrator
    participant Entry as Purchase Entry
    participant DB as Database
    participant Stock as Stock & Yard

    Staff->>Entry: Enter Supplier Invoice, Items, Rates & Yard Location
    Entry->>DB: Save as 'Pending' Approval (purchase_invoices)
    Note over DB: Live stock is NOT yet touched
    Admin->>Entry: Review Purchase Approvals (purchase_approvals.php)
    Admin->>Entry: Click "Approve & Ingest Stock"
    Entry->>DB: 1. Record stock_logs (Type: IN)
    Entry->>DB: 2. Increase product quantity
    Entry->>DB: 3. Apply Unified Pricing Rule (Updates rate across stock)
    Entry->>Stock: 4. Allocate to product_locations & Update Warehouse Location Status
```

### Key Rules Enforced
- **Admin Approval Gate:** Invoices submitted by yard staff remain `pending` until verified by an Administrator, preventing accidental inventory inflation.
- **Unified Pricing Rule:** Whenever a new shipment arrives, its purchase/selling rate updates across **all existing inventory** of that material, ensuring sales staff never quote conflicting prices for older vs newer batches.
- **Automated Yard Allocation:** Placement coordinates update `product_locations` and dynamically recalculate rack capacity.

---

## Module 3: Warehouse & Storage Location Management

### Purpose
Manages physical space across rows and bays (`Row A - Steel Pipes`, `Row B - Fasteners`, `Row C - Plates/Sheets`, `Row D - Angles & Channels`).

### Dynamic Occupancy Logic
Status is calculated dynamically from real product stock rather than static database flags:
- **`EMPTY` (0% used / 0 units):** Gray badge — Rack has no inventory.
- **`PARTIAL` (1% to 99% used / 0 < used < capacity):** Amber/Yellow badge — Rack contains inventory but has room to receive more shipments.
- **`OCCUPIED` (100%+ used / used >= capacity):** Green badge — Rack is at full capacity.

### Multi-Product Placement Visibility
- **Dedicated Table Column:** Displays exact product counts (e.g., `3 Products`, `5 Products`) and lists product names, quantities, and units.
- **Search Integration:** Users can search the table directly by **material name** to locate which bay contains that product.
- **Location Details Modal:** Displays an itemized table of all materials placed in that coordinate.

---

## Module 4: Live Inventory & Stock Auditing

### Purpose
Monitors stock movements, tracks slow-moving materials, and allows yard audits.

### Key Workflows
1. **Live Aggregations (`stock_list.php`):**
   - Shows **Received (+)**, **Deducted (-)**, and **Remaining Stock**.
   - **Last Activity:** Tracks the timestamp of the latest movement to quickly flag dead or dormant stock.
2. **Adjust Stock Engine (`api/adjust_stock.php`):**
   - **`➕ Add Stock`**: For surplus materials discovered in yard or unrecorded returns.
   - **`➖ Deduct Stock`**: For damage, rust, bent sections, theft, or scrap.
   - **`🔢 Set Exact Stock`**: Reconciles system count with physical yard audit counts.
   - **Audit Trail:** Forces mandatory remarks and writes to `stock_logs`.
3. **Cut-Pieces Yard (`cut_pieces.php`):**
   - Tracks leftover remnants from cut bundles and rolls (e.g. 5m piece left from a 15m roll), preventing scrap wastage.

---

## Module 5: Bundle & Meter Stock Allocation System

### Purpose
Solves the operational problem of selling partial lengths from rolls/bundles without corrupting bundle counts or losing remnants.

```mermaid
flowchart LR
    REQ["Customer requests: 20 Meters"] --> CHECK{"Any Open Bundle in Yard?"}
    CHECK -->|Yes: 10m in Yard Rack A1| USE_YARD["Take 10m from Open Bundle"]
    CHECK -->|No| FRESH["Open Fresh 15m Bundle"]
    USE_YARD --> NEED_MORE{"Need 10m more?"}
    NEED_MORE -->|Yes| OPEN_FRESH["Open 1 Fresh 15m Bundle"]
    OPEN_FRESH --> REMAIN["5m Remainder Created in Yard (cut_pieces)"]
    REMAIN --> RESULT["20m Dispatched to Invoice + 5m Left in Yard Rack"]
```

### Key Workflow Highlights
- **Smart Modal Allocator (`bundle_meter_modal.php`):**
  - Triggered via the "Bundle & Meter Allocator" button on line items.
  - Automatically recommends using yard remnants first.
- **Cross-Row Real-Time Tracking:**
  - If a user adds the same material on multiple rows in the same transaction, the calculator remembers in-cart allocations before saving.

---

## Module 6: Client Quotation Pipeline

### Purpose
Generates material estimates, applies margins and discounts, tracks customer follow-ups, and converts quotes into sales.

### Key Workflows
1. **Create Quotation (`create_quotation.php`):**
   - Customer search via Select2 with instant detail preview.
   - Quick **"+ New Customer"** modal allows registering clients on the spot.
   - **2-Row Line Item Card Layout:**
     - Row 1: Full-width product search + Delete button + Stock & Yard location chips.
     - Row 2: Unit Mode, Unit Rate (editable), Quantity, Subtotal.
     - Zero side-scrolling; no `+/- ADJ.` clutter.
   - Real-time calculation of items subtotal, logistics/transport charges, discount percentage, and grand total.
2. **Follow-Up & Negotiation (`quotation_view.php`):**
   - Logs call records, customer feedback, and follow-up reminders.
   - Clean printable proforma format (`quotation_print.php`).
3. **Edit Quotation (`quotation_edit.php`):**
   - Fully editable line items with live recalculation and atomic DB commit.
4. **1-Click Conversion (`quotation_convert_to_invoice.php`):**
   - Directly converts approved quotes into Sales Invoices without re-typing.

---

## Module 7: Sales Invoicing & Dispatch

### Purpose
Finalizes customer sales, deducts stock, records payment terms, and monitors delivery status.

```mermaid
stateDiagram-v2
    [*] --> CreateInvoice: Customer Order Placed
    CreateInvoice --> StockDeduction: Save Invoice
    state StockDeduction {
        [*] --> VerifyStock
        VerifyStock --> DeductProductQuantity
        DeductProductQuantity --> RecordStockLogOUT
    }
    StockDeduction --> PaymentTracking
    state PaymentTracking {
        Unpaid --> Partial
        Partial --> Paid
    }
    StockDeduction --> DeliveryTracking
    state DeliveryTracking {
        Pending --> Dispatched
        Dispatched --> Delivered
    }
    StockDeduction --> EditInvoice: Adjustments / Returns
    state EditInvoice {
        ReversePreviousStock --> ApplyNewStock
        ApplyNewStock --> LogAuditDelta
    }
```

### Key Workflows
1. **Invoice Generation (`create_invoice.php`, `invoice_save.php`):**
   - Real-time stock validation prevents over-selling.
   - Deducts items and writes `OUT` logs to `stock_logs`.
   - Tracks `paid_amount`, `payment_status` (`unpaid`, `partial`, `paid`), and `delivery_status` (`pending`, `dispatched`, `delivered`).
2. **Invoice List & Overview (`invoice_list.php`, `invoice_view.php`):**
   - Card and Table views with payment status pills and PDF/print layouts.
3. **Invoice Editing & Re-Balancing (`invoice_edit.php`):**
   - Allows changing materials, rates, or quantities on existing invoices.
   - **Atomic Stock Re-Balancing:** Safely returns previously deducted quantities, checks availability for new quantities, deducts new amounts, and logs adjustments.

---

## Module 8: Role-Based Access Control (RBAC)

The system enforces role-based navigation and execution:
| Role | Accessible Modules | Key Restrictions |
| :--- | :--- | :--- |
| **Admin** | Full access to all modules, User management, Settings, Purchase Approvals, Stock adjustments | None |
| **Sales** | Quotations, Invoices, Customer Master, Stock lookup | Cannot approve purchases, edit system users, or adjust stock |
| **Inventory Manager** | Stock List, Warehouse Locations, Cut-Pieces Yard, Purchase History | Cannot create sales invoices or modify pricing |
| **Purchase Manager** | Purchase Entry, Supplier Invoices, Location allocation | Cannot create sales quotes or invoices |

