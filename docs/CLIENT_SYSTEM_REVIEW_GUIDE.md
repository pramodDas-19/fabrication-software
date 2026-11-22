# Fabrication & Steel Inventory Management ERP
## Client System Review & Feature Specification Guide

**Prepared For:** Client Review & Final Feature Approval  
**Project:** Fabrication & Hardware ERP System (OM SAI Steel & Hardware)  
**Date of Review:** November 2026  
**Document Purpose:** This document provides an exhaustive, screen-by-screen visual breakdown of every module, page, table column, action button, and business rule in the software. Please use the **Client Review & Customization Checklist** under each screen to specify what you want to **Keep**, **Remove**, **Modify**, or **Add**.

---

## Table of Contents
1. [Overview & Executive Dashboard](#1-overview--executive-dashboard)
2. [Purchase Entry (Step 1: Supplier & Inward Bill)](#2-purchase-entry-step-1-supplier--inward-bill)
3. [Purchase Approvals (Admin Verification Console)](#3-purchase-approvals-admin-verification-console)
4. [Warehouse Locations & Bay Management](#4-warehouse-locations--bay-management)
5. [Stock Management & Live Inventory List](#5-stock-management--live-inventory-list)
6. [Cut-Pieces & Remnant Off-Cut Yard Stock](#6-cut-pieces--remnant-off-cut-yard-stock)
7. [Categories & Sub-Categories Master](#7-categories--sub-categories-master)
8. [Product Master: Add New Product](#8-product-master-add-new-product)
9. [Product Catalog & Price Management](#9-product-catalog--price-management)
10. [Create Client Quotation / Estimate](#10-create-client-quotation--estimate)
11. [All Quotations & Estimate Tracking](#11-all-quotations--estimate-tracking)
12. [Create Direct Sales Invoice](#12-create-direct-sales-invoice)
13. [Sales Invoices & Receivables Management](#13-sales-invoices--receivables-management)
14. [User Management: Add New Staff User](#14-user-management-add-new-staff-user)
15. [User List & Role-Based Access Control](#15-user-list--role-based-access-control)
16. [Consolidated Client Feedback Form](#16-consolidated-client-feedback-form)

---

### How to Use This Document
For every page shown below:
1. Review the **Screenshot** and verify the screen appearance.
2. Read the **Business Purpose & Operational Value** to understand how it helps your staff daily.
3. Review the **Data Elements, Columns & Metric Breakdown** explaining every single piece of information displayed.
4. Mark your choices in the **Client Review & Customization Checklist** table:
   - ✅ **Keep As Is**: Feature meets your requirement exactly.
   - ✏️ **Modify / Rename**: Need label changes, extra options, or calculation rule changes.
   - ❌ **Remove**: Feature is not needed for your business.
   - ➕ **Add New**: Extra fields or buttons you require on this screen.

---

## 1. Overview & Executive Dashboard

![01 Dashboard Overview](images/01_dashboard_overview.png)

### Business Purpose & Operational Value
The Dashboard is the command center of the business. It gives the owner, managing partner, and yard supervisor a single-screen real-time snapshot of financial health, procurement volume, pending receivables, and physical stock without needing to generate lengthy reports.

### Section-by-Section Breakdown

#### A. Header Bar (Minimal Executive Redesign)
- **Brand Title**: Clean company label ("OM SAI STEEL & HARDWARE") with brand dot.
- **Removed Elements**: Email display, admin text badge, and profile picture avatar removed as requested for a cleaner, distraction-free view.
- **Top-Right Quick Action**: Direct red **Logout** button with icon for quick and secure 1-click sign out.

#### B. 4 Interactive Pipeline Cards (Top Row)
*(All 4 cards are interactive and display operational counts as the primary Hero metric, with financial values as supporting details)*
1. **Quotation**:
   - *Hero Display*: Active Quotation Count (e.g. **`4 Quotes Active`**).
   - *Supporting Detail*: Total Quotation Value (`₹ 1,13,209.97`).
   - *Click Action*: Opens **Quotation List** (`quotations/quotation_list.php`).
2. **Pending Order**:
   - *Hero Display*: Count of Unsettled / Pending Orders (e.g. **`1 Unsettled Order`**).
   - *Supporting Detail*: Total Pending Value (`₹ 42,275.00`).
   - *Click Action*: Opens **Invoice List** (`invoices/invoice_list.php`) filtered for pending/unpaid orders.
3. **Payment**:
   - *Hero Display*: Count of Settled & Paid Invoices (e.g. **`1 Settled Invoice`**).
   - *Supporting Detail*: Total Collected Revenue (`₹ 360.00`).
   - *Click Action*: Opens **Invoice List** (`invoices/invoice_list.php`) filtered for paid invoices.
4. **Price List & Inventory**:
   - *Hero Display*: Registered Category Count (e.g. **`13 Categories`**).
   - *Supporting Detail*: Total Physical Stock Units (`29,830 Units` across `579 SKUs`).
   - *Click Action*: Opens **Stock Management List** (`inventory/stock_list.php`).

#### C. Warehouse Inventory by Category Section
- Displays live stock quantities across all **13 material categories** in a clean visual grid:
  - Fabrication Hardware & Fasteners (4,750 Units, 67 SKUs)
  - GI Round Pipes & Tubes (4,201 Units, 89 SKUs)
  - Roofing & Profile Sheets (3,145 Units, 62 SKUs)
  - Euro Guard Rainwater Gutters & Fittings (3,100 Units, 62 SKUs)
  - GI & MS Hollow Tubes (2,743 Units, 57 SKUs)
  - Structural Steel Flats, Angles & Channels (2,381 Units, 47 SKUs)
  - GI Welded Wire Mesh (2,299 Units, 46 SKUs)
  - Retail Meter-Cut Materials & Red Rolls (2,253 Units, 45 SKUs)
  - MS & Plain/Chequered Plates (2,038 Units, 45 SKUs)
  - GI & PVC Chainlink Fencing (1,050 Units, 21 SKUs)
  - Polycarbonate Rolls & Sheets (1,150 Units, 23 SKUs)
  - EcoPro Cement Fiber Boards & Planks (720 Units, 15 SKUs)
- Each category card includes an occupancy fill indicator and 1-click navigation to filtered stock.

#### D. Middle Section: Conversion Analytics & Team Status
1. **Quotation to Invoice Conversion Wave Chart**:
   - Smooth spline area wave chart with gradient shading comparing monthly **Quotations Given** vs **Invoices Converted**.
   - Features a live **Conversion Rate % Pill** showing the percentage of quotes that successfully turned into paying invoices.
2. **Active Team Widget**:
   - Live roster of authorized staff members, user codes, email, and role badges (`Admin`, `Sales`, `Inventory`).
   - Shortcut link to **User Management** (`users/userlists.php`).

#### E. Bottom Section: Real-time Operational Workspaces
1. **Recent Quotations Table**:
   - Shows the last 5 quotations generated with Quote #, Customer Name, Company, Amount (₹), Status Badge (`Draft`, `Final`, `Converted`), and 1-click preview eye button.
2. **Recent Invoices & Orders Table**:
   - Shows the last 5 sales invoices with Invoice #, Customer Name, Amount (₹), Payment Status Badge (`Paid` / `Unpaid`), and 1-click invoice preview eye button.

### Client Review & Customization Checklist (Dashboard)
| Element / Field | Redesign State | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Clickable Quotation Card | Active | [ ] Keep [ ] Modify | *Links to Quotation List* |
| Clickable Pending Order Card | Active | [ ] Keep [ ] Modify | *Links to Unsettled Invoices* |
| Clickable Payment Card | Active | [ ] Keep [ ] Modify | *Links to Settled Invoices* |
| Clickable Price List & Inventory Card | Active | [ ] Keep [ ] Modify | *Links to Stock List* |
| Quote to Invoice Conversion Chart | Active | [ ] Keep [ ] Modify | *Shows monthly conversion rate* |
| Active Team Widget | Active | [ ] Keep [ ] Modify | *Shows staff online* |
| Recent Quotations Table | Active | [ ] Keep [ ] Modify | *Quick access to recent quotes* |
| Recent Invoices Table | Active | [ ] Keep [ ] Modify | *Quick access to recent bills* |

---

## 2. Purchase Entry (Step 1: Supplier & Inward Bill)

![02 Purchase Entry](images/02_purchase_entry.png)

### Business Purpose & Operational Value
This screen is used by the yard gatekeeper or inventory clerk whenever a delivery truck arrives from a supplier (e.g., Tata Steel, Jindal, local mills). It prevents duplicate bills, tracks lorry receipts, and starts the audit trail before materials enter the yard.

### Step-by-Step Breakdown
1. **Multi-Step Procurement Flow**:
   - **Step 1: Supplier & Invoice Details** (Current view)
   - **Step 2: Add Purchased Materials & Bundles**
   - **Step 3: Verification & Submit for Admin Approval**

#### Fields on Step 1:
- **Supplier Name Dropdown / Selector**:
  - *Purpose*: Pick existing registered vendor or click **`+ New Supplier`** to add a supplier on the fly.
- **Purchase Invoice / Bill Number**:
  - *Purpose*: Supplier’s official tax invoice or challan number. System prevents entering the same bill twice.
- **Invoice Date**:
  - *Purpose*: Date printed on the vendor’s tax invoice.
- **Received Date**:
  - *Purpose*: Actual physical arrival date at your gate/yard. Helps detect supplier delivery delays.
- **Payment Status (Paid / Unpaid / Partial)**:
  - *Purpose*: Records whether lorry was paid advance, cash-on-delivery, or on 30-day credit.
- **Payment Mode (Cash / Bank Transfer / Cheque / Credit)**:
  - *Purpose*: Accounting trail for mode of payment.
- **Document / Bill Upload**:
  - *Purpose*: Upload scanned photo/PDF of physical supplier challan for paperless records.
- **Delivery Vehicle No. & Notes**:
  - *Purpose*: Record vehicle registration number (e.g. `MH-12-AB-1234`) and gate pass details.

### Client Review & Customization Checklist (Purchase Entry)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Supplier Quick Dropdown | Included | [ ] Keep [ ] Modify | |
| Supplier Bill / Invoice # | Mandatory | [ ] Keep [ ] Modify | |
| Separate Received Date vs Invoice Date | Included | [ ] Keep [ ] Remove | |
| Payment Status & Method | Included | [ ] Keep [ ] Move to Accounts | |
| Vehicle Number & Gate Notes | Included | [ ] Keep [ ] Remove | |
| Scanned Bill / Invoice Upload | Included | [ ] Keep [ ] Remove | |
| Freight / Transport Charges Field | Optional | [ ] Add [ ] Not Needed | *Add freight paid to driver* |

---

## 3. Purchase Approvals (Admin Verification Console)

![03 Purchase Approvals](images/03_purchase_approvals.png)

### Business Purpose & Operational Value
In steel and fabrication yards, junior staff or weighbridge clerks enter goods received, but **stock must NOT automatically enter live saleable inventory until an authorized manager or owner inspects the delivery**. This console prevents stock theft, weight discrepancies, and billing errors.

### Column-by-Column Table Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`#`** | Sequential System ID | Unique internal audit sequence number. |
| **`INVOICE #`** | Supplier Tax Bill Number | Matches physical invoice paper from supplier. |
| **`SUPPLIER`** | Vendor / Mill Name | Identifies who provided the steel/hardware. |
| **`PURCHASE DATE`** | Date of Invoice | Date of billing. |
| **`ITEMS`** | Item Count | How many distinct products or bundle types were in this lorry. |
| **`TOTAL AMOUNT`** | Invoice Value (₹) | Total purchase bill amount in Indian Rupees. |
| **`ENTERED BY`** | Data Entry Operator | Shows which staff member keyed in the record. |
| **`STATUS`** | Current Verification State | Yellow badge (`Pending Approval`), Green badge (`Approved`), Red badge (`Rejected`). |
| **`ACTIONS`** | Admin Controls | **Eye Icon**: Opens modal with exact bundle weights, lengths, rates, and test certs.<br>**Approve Button**: Instantly transfers items into active warehouse locations and updates stock.<br>**Reject Button**: Sends back to draft with a mandatory rejection note. |

### Client Review & Customization Checklist (Purchase Approvals)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Maker-Checker (Staff Enters, Admin Approves) | Active | [ ] Keep [ ] Disable (Auto-approve) | |
| Rejection Note Requirement | Active | [ ] Keep [ ] Modify | |
| Entered By Operator Name | Active | [ ] Keep [ ] Remove | |
| Direct Print Button on Pending Bill | Optional | [ ] Add [ ] Not Needed | |

---

## 4. Warehouse Locations & Bay Management

![04 Warehouse Locations](images/04_warehouse_locations.png)

### Business Purpose & Operational Value
Fabrication and steel yards store heavy, bulky items across outdoor yards, covered sheds, cantilever racks, and floor bays. This screen provides a visual map of physical storage capacity so yard supervisors instantly know where space is available for arriving trucks.

### Summary Metrics (Top KPI Cards)
- **Total Locations (`12`)**: Total defined racks, bays, and yard zones.
- **Occupied (`6`)**: Locations currently holding goods.
- **Partial (`4`)**: Locations holding some stock with remaining available capacity.
- **Empty (`2`)**: Clear locations ready to receive new materials.

### Column-by-Column Table Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`#`** | Row Number | Order index. |
| **`LOCATION CODE`** | Yard / Bay Code (e.g. `A1`, `B2`, `C1`) | The physical tag or sign painted on the yard bay or rack. |
| **`ROW / ZONE AREA`** | Functional Storage Zone | E.g., `Row A - Steel Pipes`, `Row B - Fasteners`, `Row C - Plates/Sheets`. |
| **`DESCRIPTION & NOTES`** | Permitted Material Types | Notes whether area is for heavy plates, hollow sections, or light fittings. |
| **`CAPACITY`** | Max Physical Capacity | Maximum quantity (in pieces, bundles, or tons) that this bay can hold. |
| **`USED`** | Current Occupied Stock | Real-time aggregate count of all products currently stored in this rack. |
| **`AVAILABLE`** | Free Space Remaining | Calculated as `Capacity - Used`. Prevents overloading racks. |
| **`OCCUPANCY`** | Percentage Bar & % | Color-coded progress bar (Green/Orange/Red) showing utilization. |
| **`STATUS`** | Occupancy Classification | `EMPTY` (0%), `PARTIAL` (1% to 89%), `OCCUPIED` (90% to 100%). *(Updated as requested)* |
| **`ACTIONS`** | Management Buttons | **Eye Icon**: View all specific products stored in this location.<br>**Pencil Icon**: Edit location details/capacity.<br>**Trash Icon**: Delete unused location. |

> [!NOTE]
> **Multi-Product Support**: Clicking the **Eye Icon** on any location displays a breakdown of all individual products sharing that location (e.g., both Standard Pipes and Seamless Pipes stored in Bay A1).

### Client Review & Customization Checklist (Warehouse Locations)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Capacity in Pieces vs Metric Tons | Pieces (Qty) | [ ] Keep Pieces [ ] Use Metric Tons [ ] Both | |
| Status Thresholds (1% = Partial) | Configured | [ ] Keep [ ] Modify | |
| View Multi-Product Stored Breakdown | Included | [ ] Keep [ ] Modify | |
| QR Code / Barcode per Yard Bay | Optional | [ ] Add [ ] Not Needed | *Scan bay QR with mobile to see stock* |

---

## 5. Stock Management & Live Inventory List

![05 Stock Management](images/05_stock_management.png)

### Business Purpose & Operational Value
This is the single most critical screen in the ERP for daily operations. It gives sales staff, counter clerks, and yard managers a live, unified view of available physical stock, total goods ever received, total goods dispatched, storage locations, and audit adjustment tools.

### Column-by-Column Table Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`#`** | Sequence Number | Line item identifier. |
| **`PRODUCT / SKU`** | Product Description & Code | Displays full trade name, size/dimensions (e.g. `6" x 10ft (8mm) Wooden Textured Plank`), brand, and SKU code. |
| **`CATEGORY`** | Primary Material Group | Identifies category (e.g. `EcoPro Cement Fiber Boards & Planks`). |
| **`TOTAL RECEIVED`** | Lifetime Inward Receipts | Total cumulative quantity received through approved purchase bills since system launch. |
| **`DEDUCTED`** | Lifetime Outward Dispatches | Total cumulative quantity sold, invoiced, fabricated, or written off. |
| **`CURRENT STOCK`** | Live Physical Available Stock | Net current inventory balance calculated dynamically: `Received - Deducted ± Manual Adjustments`. |
| **`UNIT`** | Measurement Unit | Billing unit (Piece, Kg, Meter, Sheet, Bundle). |
| **`LOCATION`** | Physical Yard Rack / Bay | Shows exact yard location badge (e.g. `C2`) or `UNASSIGNED`. |
| **`LAST ACTIVITY`** | Audit Timestamp & Trigger | Displays the exact date, time, and transaction type of the most recent movement (e.g., `03 Nov 2026 14:32 (Invoice #INV-006)` or `Purchase Entry #4`). |
| **`ADJUST STOCK`** | Physical Audit Correction Modal | Dedicated button for yard supervisors to reconcile physical stock variance against system numbers (e.g., physical count after annual audit, damaged goods write-off). |
| **`ACTIONS`** | Transaction Ledger | View complete chronological history of every single inward/outward event for this SKU. |

### Client Review & Customization Checklist (Stock Management)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Total Received vs Deducted Columns | Included | [ ] Keep [ ] Remove [ ] Hide for Sales | |
| Current Live Stock Column | Core Field | [ ] Keep [ ] Modify | |
| Location Badge on Stock Table | Included | [ ] Keep [ ] Remove | |
| Last Activity Column | Included | [ ] Keep [ ] Remove | |
| Adjust Stock Button (With PIN / Admin only) | Restricted | [ ] Keep [ ] Restrict to Admin Only | |
| Reorder Level Alert Flag (Red highlight) | Included | [ ] Keep [ ] Modify | |
| Export to Excel / CSV Button | Included | [ ] Keep [ ] Modify | |

---

## 6. Cut-Pieces & Remnant Off-Cut Yard Stock

![06 Cut-Pieces Yard Stock](images/06_cut_pieces_yard.png)

### Business Purpose & Operational Value
In steel and fabrication industries, customers frequently request non-standard lengths (e.g., cutting a standard 6-meter steel pipe into 4.2 meters, or trimming an 8x4 sheet). The remaining 1.8-meter piece ("off-cut" or remnant) is valuable inventory. Without this module, remnants get lost, rusted, or stolen in the scrap yard. This screen tracks, prices, and sells off-cuts profitably.

### Column-by-Column Table Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`#`** | Cut Item ID | Unique identifier for each off-cut batch. |
| **`PARENT PRODUCT`** | Master Raw Material SKU | The original full-length product from which this piece was cut. |
| **`OFF-CUT DIMENSIONS`** | Exact Length / Size | Specific dimensions remaining (e.g. `1.80 RMT`, `3ft x 4ft Plate`). |
| **`QUANTITY AVAILABLE`** | Number of Off-Cut Pieces | Count of remnants available with these exact dimensions. |
| **`YARD BIN / RACK`** | Scrap Yard Storage Coordinate | Designated scrap rack or remnant bin where workers can locate it. |
| **`REMNANT RATE / VALUE`** | Discounted / Salvage Price | Selling rate per piece or per kg for this leftover section. |
| **`STATUS`** | Usability Status | `Available for Sale`, `Reserved for Job Order`, `Scrap / Melt Only`. |
| **`ACTIONS`** | Operations | **Add to Quotation**: Sell directly to a client looking for short lengths.<br>**Scrap**: Write off to metal recycling. |

### Client Review & Customization Checklist (Cut-Pieces)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Cut-Pieces Tracking Module | Included | [ ] Keep [ ] Remove if not cutting steel | |
| Parent Product Linkage | Included | [ ] Keep [ ] Modify | |
| Custom Off-Cut Dimensions Field | Included | [ ] Keep [ ] Modify | |
| Sell Off-Cut in Standard Invoice | Included | [ ] Keep [ ] Modify | |

---

## 7. Categories & Sub-Categories Master

![07 Categories & Sub-Categories](images/07_categories_subcategories.png)

### Business Purpose & Operational Value
Organizes potentially thousands of inventory items into a structured 2-tier tree (e.g., *Steel Pipes > GI Pipes*, *Plates & Sheets > Chequered Plates*, *Fasteners > Anchor Bolts*). This allows sales clerks to quickly filter materials during phone inquiries.

### Screen Breakdown
- **Left Panel (Create / Edit Form)**:
  - Category Name (e.g., `Cement Fiber Boards`).
  - Parent Category Dropdown (Leave empty for root category, or select parent to create a Sub-Category).
  - Short Code (Prefix used in automated SKU generation).
  - Description & Material Standards (e.g., IS standards, grade).
- **Right Panel (Categories Overview Table)**:
  - **Category Name & Icon**: Clear visual category title.
  - **Sub-Categories Count Badge**: Shows how many child classifications exist.
  - **Total Products Count**: Shows how many live SKUs belong to this family.
  - **Actions**: Edit name/details or safely Delete (system blocks deletion if live products exist).

### Client Review & Customization Checklist (Categories)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| 2-Tier Category / Sub-Category Structure | Included | [ ] Keep [ ] Needs 3-Tiers | |
| Auto SKU Prefix Generation from Category Code | Included | [ ] Keep [ ] Remove | |
| Category Specific HSN Code Assignment | Optional | [ ] Add [ ] Keep at Product Level | |

---

## 8. Product Master: Add New Product

![08 Add Product](images/08_add_product.png)

### Business Purpose & Operational Value
The single entry form for registering new materials in the ERP. It handles complex industrial fabrication specifications, physical dimensions, GST tax slabs, and warehouse assignment.

### Detailed Field-by-Field Breakdown

#### Section 1: Basic Profile & Hierarchy
- **Product Name**: Full descriptive trade title (e.g., `EcoPro Architectural Textured Planks`).
- **Brand / Manufacturer**: Mill or brand name (e.g., `EcoPro`, `Tata`, `Jindal`, `Generic`).
- **Category & Sub-Category**: Dropdown assignment to master tree.
- **Product Code / SKU**: Internal item code (auto-generated or manual).
- **Barcode / QR Code**: For handheld scanner integration.

#### Section 2: Calculation Modes (Critical Industrial Feature)
The software supports 5 specialized billing and measurement modes:
1. **Per Piece (Nos / Pcs)**: Standard counting unit.
2. **Weight Based (Kg / Ton / Quintal)**: Multiplies weight by rate per kg (essential for structural steel).
3. **Length Based (Running Meter / RMT / Feet)**: For pipes, channels, and angles.
4. **Area Based (Sq.Ft / Sq.Meter)**: For plates, metal sheets, and fiber boards.
5. **Pack / Bundle Mode**: For boxed hardware, nuts, bolts, and electrodes.

#### Section 3: Physical Specifications
- **Length, Width, Thickness / Gauge**: Dimensions recorded for engineering calculation.
- **Weight per Piece (Theoretical Weight)**: Stored so the system can automatically convert piece count into total lorry weight for dispatch.

#### Section 4: Commercials, Pricing & Taxes
- **Purchase Cost Rate (₹)**: Base cost from supplier.
- **Selling Price / MRP (₹)**: Default wholesale or retail price.
- **GST Slab**: Dropdown for `0%`, `5%`, `12%`, `18%`, `28%`.
- **HSN / SAC Code**: Official 8-digit GST commodity classification code for tax invoices.

#### Section 5: Inventory Settings & Location
- **Initial Stock Opening Balance**: Starting count at time of software setup.
- **Low Stock Threshold Alert**: Triggers dashboard alert when quantity drops below this level.
- **Default Yard / Warehouse Location**: Preferred rack assignment.

### Client Review & Customization Checklist (Add Product)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| 5 Calculation Modes (Piece, Weight, Length, Area, Pack) | Active | [ ] Keep All [ ] Select Specific Modes Only | |
| Theoretical Unit Weight Field (Kg/pc) | Active | [ ] Keep [ ] Remove | |
| HSN Code & GST Slab Dropdown | Active | [ ] Keep [ ] Modify | |
| Min / Max Stock Alert Levels | Active | [ ] Keep [ ] Remove | |
| Secondary Selling Rate (Wholesale vs Retail Price) | Single Rate | [ ] Add Dual Pricing [ ] Single Rate OK | |

---

## 9. Product Catalog & Price Management

![09 Product Catalog](images/09_product_catalog.png)

### Business Purpose & Operational Value
A consolidated catalog view that allows managers to browse items grouped by category, filter by measurement mode, search by brand, and perform bulk price revisions when steel market prices fluctuate.

### Action Controls (Top Bar)
- **Grid vs Table View Toggle**: Switch between visual product cards and compact data rows.
- **`+ Add Product`**: Shortcut to create a new item.
- **`Change Price` (Bulk Revision)**: Allows quick update of selling prices across an entire category without editing products one-by-one.
- **`Delete Selected`**: Bulk cleanup tool for obsolete items.

### Table Columns Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`[Selection Checkbox]`** | Multi-select box | Selects items for bulk price revision or bulk deletion. |
| **`PRODUCT NAME`** | Full Specification Title | Detailed name including size, thickness, and material finish. |
| **`MODE`** | Billing Mode | Shows whether item is priced `Per Piece`, `By Kg`, or `Per Meter`. |
| **`BRAND`** | Manufacturer | Brand name. |
| **`LOCATION`** | Yard Bin Assignment | Direct yard code badge (e.g. `C2`) or `UNASSIGNED`. |
| **`QUANTITY`** | Current Stock | Highlighted green/yellow badge showing available inventory. |
| **`WEIGHT`** | Unit Weight | Theoretical weight per piece (e.g. `6.5 kg`, `42.0 kg`, `50.0 kg`). |
| **`LAST PURCHASE PRICE`** | Historical Cost | Most recent rate paid to supplier (helps ensure sales staff never sell below cost). |
| **`PRICE / RATE`** | Selling Price | Active selling rate (e.g. `₹ 320.00 / Piece`, `₹ 1,380.00 / Piece`). |
| **`ACTIONS`** | Row Controls | **Eye Icon**: View item details.<br>**Pencil Icon**: Edit specifications/price.<br>**Trash Icon**: Delete item. |

### Client Review & Customization Checklist (Product Catalog)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Category Accordion Grouping | Active | [ ] Keep [ ] Plain Flat Table | |
| Last Purchase Price Visible on Table | Active | [ ] Keep [ ] Hide from Non-Admin Staff | |
| Bulk Price Revision Tool | Active | [ ] Keep [ ] Modify | |
| Search by Location / Brand / Size | Active | [ ] Keep [ ] Modify | |

---

## 10. Create Client Quotation / Estimate

![10 Create Quotation](images/10_create_quotation.png)

### Business Purpose & Operational Value
In the fabrication and hardware sector, customers, fabricators, and civil contractors always request a formal quote before placing orders. This screen creates itemized quotes with automated pricing, transport costs, and discount calculations **without deducting stock from inventory**.

### Section-by-Section Breakdown

#### 1. Customer Information
- **Customer Dropdown**: Pick registered customer with instant phone/company display.
- **`+ New Customer` Button**: Add customer details immediately without leaving this screen.

#### 2. Materials & Line Items Builder
- **Material Selector**: Live autocomplete searching across product name, size, or SKU.
  - Automatically displays **Current Stock Available** and **Yard Location** right under the input to prevent quoting items out of stock!
- **Unit Mode**: Auto-fills from master (e.g. `Per Piece`, `By Weight`).
- **Rate (₹)**: Auto-fills standard rate, but sales staff can adjust if permitted.
- **Quantity**: Enter quantity required by client.
- **Subtotal (₹)**: Auto-calculated: `Rate * Quantity`.
- **`+ Add Another Material`**: Dynamically appends extra rows for multi-item quotes.
- **Trash Can Icon**: Removes unwanted rows.

#### 3. Follow-up & Commercial Notes
- **Follow-up Date**: Calendar picker to set an automatic reminder for sales staff to call the client.
- **Contact Channel**: Dropdown (`Phone Call`, `WhatsApp`, `Email`, `Yard Visit`).
- **Validity & Commercial Notes**: Free-text field for commercial terms (e.g. *"Valid for 7 days. Ex-yard price. Unloading at buyer's cost"*).

#### 4. Order Summary & Totals
- **Materials Subtotal (₹)**: Sum of all line items.
- **Transport / Logistics (₹)**: Delivery freight charge.
- **Discount (% or flat ₹)**: Commercial discount.
- **Grand Total (₹)**: Final payable estimate value.
- **`Save as Draft` Button**: Stores estimate safely.

> [!IMPORTANT]
> **Inventory Protection Rule**: Saving a quotation **NEVER deductions stock**. Stock deduction is strictly reserved for finalized invoices.

### Client Review & Customization Checklist (Create Quotation)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Live Stock & Location Preview under Product | Active | [ ] Keep [ ] Remove | |
| Transport / Logistics Freight Field | Active | [ ] Keep [ ] Remove | |
| Follow-up Date & Communication Channel | Active | [ ] Keep [ ] Remove | |
| Terms & Validity Notes Box | Active | [ ] Keep [ ] Modify | |
| One-Click "Convert to Invoice" Action | Active | [ ] Keep [ ] Modify | |
| Direct WhatsApp Share Button | Optional | [ ] Add [ ] Not Needed | *Send quotation PDF directly via WhatsApp* |

---

## 11. All Quotations & Estimate Tracking

![11 All Quotations](images/11_all_quotations.png)

### Business Purpose & Operational Value
A sales pipeline management dashboard where business owners and sales reps track all open estimates, follow up with pending prospects, and convert accepted quotes into finalized tax invoices with zero re-typing.

### Display Modes & Filters
- **Card View vs Table View Toggle**: Visual sales cards (as displayed) or compact spreadsheet table.
- **Filter Dropdown**: Filter quotes by status: `All`, `Draft`, `Final`, `Converted to Invoice`, `Expired`.
- **Search Bar**: Search instantly by client name, company, phone number, or quote ID.

### Breakdown of Individual Quotation Cards
- **Header Badges**:
  - **Quotation ID**: Unique identifier (e.g. `QTN-ADM-261031-149`, `QUO-1792560503`).
  - **Status Badge**:
    - 🟢 `CONVERTED TO INVOICE`: Customer accepted and bill was generated.
    - 🔵 `FINAL`: Formal quote issued, awaiting client decision.
    - 🟡 `DRAFT`: Internal calculation in progress.
- **Customer Block**:
  - Full Client Name (e.g. `Rahul`, `Pramod Das`).
  - Company Name (e.g. `Cosmic Solutions`).
  - Direct Phone Number with clickable dialer link.
- **Metadata Summary**:
  - Number of Line Items (e.g. `2 line items`, `3 line items`).
  - Quotation Date (e.g. `31 Oct 2026`).
  - Created By (Staff email or admin name).
  - 🔔 **Follow-up Alert Date**: Highlights upcoming or overdue follow-up calls in yellow.
- **Quotation Value**: Prominent large bold currency figure (e.g. `₹ 42,275.00`, `₹ 35,660.00`).
- **Action Buttons**:
  - **`View Details`**: Opens comprehensive preview modal with item breakdown.
  - **Pencil Icon**: Edit prices or quantities.
  - **Printer Icon**: Prints professional estimate document or exports PDF with company letterhead.
  - **Trash Icon**: Deletes draft quotation.

### Client Review & Customization Checklist (All Quotations)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Visual Card View Interface | Active | [ ] Keep [ ] Prefer Table View Default | |
| Follow-up Date Reminder Alert | Active | [ ] Keep [ ] Remove | |
| Direct Phone Call Link | Active | [ ] Keep [ ] Remove | |
| Quotation Expiry Auto-Flag (e.g. 7 Days) | Active | [ ] Keep [ ] Modify | |

---

## 12. Create Direct Sales Invoice

![12 Create Invoice](images/12_create_invoice.png)

### Business Purpose & Operational Value
Used for direct counter sales, walk-in customers, or billing without prior quotation. Finalizing an invoice executes the legal tax sale, generates the GST tax bill, and **immediately deducts the physical quantities from yard inventory**.

### Section-by-Section Breakdown

#### 1. Customer Selection
- Pick existing customer or click `+ New Customer`.
- Pre-fills GSTIN, billing address, and phone number.

#### 2. Materials & Line Items
- Product search with live stock preview.
- Quantity, Billing Unit, and Applied Rate.
- Automatic line total calculation.

#### 3. Payment & Commercial Terms
- **Invoice Date**: Billing date.
- **Payment Due Date**: Credit period tracking (e.g. 15-day or 30-day payment deadline).
- **Payment Status Dropdown**:
  - `Paid`: Cash or digital payment received on spot.
  - `Unpaid`: Billed on credit terms; increments customer ledger balance.
  - `Partial`: Part-payment received.
- **Delivery Status Dropdown**:
  - `Pending`: Material awaiting truck loading in yard.
  - `Dispatched`: Loaded and on the road.
  - `Delivered`: Signed delivery challan received.
- **Payment Method**: Dropdown for `Cash`, `UPI / QR`, `Bank Transfer (NEFT/RTGS)`, `Cheque`, `Credit Account`.
- **Notes / Remarks**: Lorry number, driver contact, e-way bill reference.

#### 4. Summary & Finalization
- Subtotal, Logistics, Discount, Grand Total.
- **`Create & Finalize Invoice` Button**: Single click generates invoice, creates accounting ledger entry, and decrements stock.

### Client Review & Customization Checklist (Create Invoice)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Immediate Stock Deduction Trigger | Core Rule | [ ] Keep [ ] Modify | |
| Due Date / Credit Tracking Field | Active | [ ] Keep [ ] Remove for Cash Only | |
| Delivery Status (Pending / Dispatched / Delivered) | Active | [ ] Keep [ ] Remove | |
| Multiple Payment Modes (UPI, Cheque, Bank, Cash) | Active | [ ] Keep [ ] Modify | |
| Auto E-Way Bill Number Input Field | Optional | [ ] Add [ ] Not Needed | |

---

## 13. Sales Invoices & Receivables Management

![13 Sales Invoices](images/13_sales_invoices.png)

### Business Purpose & Operational Value
The financial tracking console for managing receivables, spotting overdue debtor balances, generating delivery challans, and printing tax bills.

### Navigation & Filter Controls
- **Quick Status Pills (Top)**:
  - `All (2)`: Complete sales ledger.
  - `Unpaid`: Focuses on outstanding credit accounts.
  - `Paid`: Fully collected invoices.
  - `Delivered`: Goods physically delivered.
  - `Pending Delivery`: Sold goods still occupying yard space.
- **Advanced Filters**: Filter by Payment Mode, Delivery Status, or Bill Source (Direct vs converted from Quotation).

### Invoice Card Details
- **Invoice Number Badge**: (e.g. `INV-261031-0006`).
- **Linked Quotation Badge**: Shows origin estimate if converted (e.g. `🔗 QTN-0006`).
- **Payment Status Badge**: Orange `UNPAID` or Green `PAID`.
- **Delivery Status Badge**: `PENDING` or `DELIVERED`.
- **Customer Information**: Full name, business trade name, telephone.
- **Billing Dates**: Bill Date, Due Date, and Billed By operator email.
- **Total Amount**: Final bill amount in bold currency.
- **Actions**:
  - **`View Invoice`**: Full A4 preview.
  - **Pencil Icon**: Edit payment status or notes.
  - **Print Icon**: Generates GST Tax Invoice printout.
  - **Trash Icon**: Cancel / Void invoice (requires admin PIN and reverses stock).

### Client Review & Customization Checklist (Sales Invoices)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Quick Status Filter Pills (Unpaid, Paid, Pending Delivery) | Active | [ ] Keep [ ] Modify | |
| Linked Quotation Reference Badge | Active | [ ] Keep [ ] Remove | |
| Payment Status Toggle (Mark as Paid button) | Active | [ ] Keep [ ] Modify | |
| Print Format (A4 Full Page vs A5 Half Page) | A4 Standard | [ ] A4 [ ] A5 Half Page [ ] Thermal Slip | |

---

## 14. User Management: Add New Staff User

![14 Add User](images/14_add_user.png)

### Business Purpose & Operational Value
Allows the owner to create individual secure login accounts for counter sales clerks, warehouse supervisors, and accountants without sharing passwords or granting unauthorized access to purchase rates and company profit margins.

### Form Fields
- **Full Name**: Employee name.
- **Email Address**: Login username.
- **Password**: Secure encrypted password.
- **Role Dropdown**:
  - `Admin`: Unrestricted master access across all pages, financial cards, approvals, and deletion tools.
  - `Storekeeper / Yard Supervisor`: Access to Warehouse Locations, Stock List, Purchase Entry, and Cut-Pieces Yard. Hidden from sales financial totals.
  - `Sales Executive`: Access to Product Catalog, Quotations, and Invoicing. Blocked from purchase approvals and purchase costs.
  - `Accountant`: Access to Sales Invoices, Purchase Bills, Payment Reconciliation, and Tax reports.

### Client Review & Customization Checklist (Add User)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Role-Based Access Control (Admin, Storekeeper, Sales, Accountant) | Active | [ ] Keep [ ] Add Custom Roles | |
| Password Reset / Change Feature | Active | [ ] Keep [ ] Modify | |
| Restrict Staff from Seeing Purchase Rates | Active | [ ] Keep [ ] Modify | |

---

## 15. User List & Role-Based Access Control

![15 User List](images/15_user_list.png)

### Business Purpose & Operational Value
Administrative audit table showing all employees with system access, their permission roles, and quick tools to deactivate former employees immediately to protect business data.

### Table Columns Breakdown
| Column Name | Business Meaning | Operational Value |
| :--- | :--- | :--- |
| **`SR. NO.`** | Sequence Number | Row index. |
| **`NAME`** | Employee Name | Staff member full name (e.g. `Admin`). |
| **`USER CODE`** | Short Code | 3-letter system code (e.g. `adm`) used in transaction audit logs. |
| **`EMAIL`** | Login Credential | Official login email address (`admin@example.com`). |
| **`ROLE`** | Assigned Permission Level | System access role (`Admin`, `Sales`, `Inventory`). |
| **`CREATED ON`** | Account Creation Date | Exact timestamp of when credentials were created. |
| **`STATUS`** | Account State | Green badge (`Active`) or Red badge (`Disabled`). |
| **`ACTION`** | Management Buttons | **Pencil Icon**: Edit name, email, or change password.<br>**Trash Icon**: Deactivate/delete account. |

### Client Review & Customization Checklist (User List)
| Element / Field | Default Status | Client Decision | Remarks / Change Requested |
| :--- | :--- | :--- | :--- |
| Active / Disabled Account Status Toggle | Active | [ ] Keep [ ] Modify | |
| Audit User Code (3 letters) | Active | [ ] Keep [ ] Remove | |
| Activity Log per User (Who created which bill) | Active in DB | [ ] Add Visible Table [ ] Internal Only | |

---

## 16. Consolidated Client Feedback Form

Please fill in any overarching requirements or changes across the entire software application below:

### A. General Business Branding & Header
1. **Company Name to Display**: __________________________________________________
2. **GSTIN Number**: ___________________________________________________________
3. **Registered Yard Address**: __________________________________________________
4. **Official Phone & Email for Invoices**: _________________________________________

### B. Modules to Enable or Disable
- [ ] **Purchases & Approvals**: [ ] Keep As Is  [ ] Simplify (Remove Admin Approval step)
- [ ] **Warehouse Locations**: [ ] Keep As Is  [ ] Remove Locations (Keep flat inventory only)
- [ ] **Cut-Pieces Yard**: [ ] Keep As Is  [ ] Disable (We do not cut standard lengths)
- [ ] **Quotations Module**: [ ] Keep As Is  [ ] Simplify
- [ ] **Multi-Currency**: [ ] INR (₹) Only  [ ] Other: ___________________________

### C. Specific Column or Field Additions / Removals
*(Please list any specific columns you want added or deleted on Stock List, Invoices, or Quotations)*
1. __________________________________________________________________________
2. __________________________________________________________________________
3. __________________________________________________________________________

---
**Report Generated for Client Review**  
*Fabrication ERP Development Team*
