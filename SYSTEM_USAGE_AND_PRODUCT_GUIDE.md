# 📘 OM SAI STEEL & FABRICATION — COMPREHENSIVE USER & TECHNICAL GUIDE

---

## 📌 Executive Summary
This document outlines:
1. **What Has Been Done**: Summary of all updates, architecture enhancements, calculations synchronization, and data importation from `Om sai data.xlsx`.
2. **How the System Works**: Core principles, measurement calculation modes, and pricing dynamics.
3. **Step-by-Step User Guides**: Real-world operational workflows, specifically **How to Add a Product**, **Purchase Entry**, and **Quotation Creation**.
4. **Database & Deployment**: SQLite local usage vs. Hostinger MySQL deployment.

---

## 1. What Things We Have Done

### A. Database Enhancements & Migration
- **Added `size` Column to Products**: Cleanly accommodates dimensions (e.g. `20x20x1.40`, `40x40x1.80`, `8ft`, `15m Roll`).
- **Seeded Complete Category & Subcategory Taxonomy**: Built 13 categories and 35+ subcategories matching steel fabrication domains (Apollo Pipes, Jindal Sections, Roofing, Beams/Angles, Polycarbonate/Multiwall, Mesh, Hardware, Gutter Accessories, EcoPro).
- **Direct Push of Excel Inventory**: Extracted all 17 sheets of [Om sai data.xlsx](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/Om%20sai%20data.xlsx) (541 items) and pushed into the active SQLite database ([fabrication_admin.db](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/fabrication_admin.db)), bringing the total live catalog to **579 products**.
- **Hostinger MySQL Export Engine**: Generated [hostinger_database_dump.sql](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/hostinger_database_dump.sql) with compatible MySQL syntax, foreign key protections, and table structures for one-click Hostinger phpMyAdmin deployment.

### B. Product Form Upgrades (`add_product.php` & `update_product.php`)
- **Added Dedicated Calculation Methods**:
  - `⚖️ Weight × Rate / Per Kg (weight_x_cost)`: For structural steel, tubes, angles, and flats.
  - `🌀 Per Bundle / Roll (per_bundle)`: For mesh rolls, chainlink rolls, and multiwall rolls.
  - `📏 Per Foot (per_foot)`: For roofing sheets cut or sold by running feet.
  - `📦 Per Piece / Fixed (per_piece)`: For hardware, plain sheets, accessories.
  - `📐 Per Meter (per_meter)`: For continuous rolls cut by meter.
- **Optional Selling Price**: In the wholesale steel trade, cost equals rate. If selling price is left blank, it automatically defaults to base price.
- **Optional Storage Locations**: Can be left blank or assigned on the fly (defaults to `'UNASSIGNED'` if not provided).
- **Live Piece Cost Estimator**: When selecting `Weight × Rate`, the form dynamically calculates `Weight (kg) × Rate/kg = Unit Cost/Piece` in real time.

### C. Purchase & Quotation Engines Synchronized
- **Purchase Restocking (`purchase_entry.php`)**: When receiving pipes or steel weighed on a weighbridge or scale, total cost auto-calculates as:
  $$\text{Total Cost} = \text{Quantity} \times \text{Weight per Piece (kg)} \times \text{Rate/kg}$$
  If actual weighbridge weight varies, entering the gross scale weight instantly recalculates the invoice total.
- **Quotation Billing (`create_quotation.php`)**: When quoting customers for steel sections, selecting a product auto-pulls its standard weight, dimensions, and computes the rate accurately according to the calculation mode.

---

## 2. How the System Works

### The Core Calculation Modes
Steel and fabrication materials cannot be priced with a simple "flat price" because they are bought and sold in different physical units:

| Calculation Mode | Typical Products | How Total Amount is Calculated |
| :--- | :--- | :--- |
| **`weight_x_cost`** | Apollo Hollow Sections, Jindal Pipes, Flats, Angles, Beams, Plates | $\text{Qty} \times \text{Weight (kg)} \times \text{Rate per kg}$ |
| **`per_piece`** | Gutter Nozzles, Screws, Fasteners, GI Plain Sheets, EcoPro Planks | $\text{Qty} \times \text{Rate per Piece}$ |
| **`per_foot`** | Georoof Roofing Sheets (8ft, 10ft, 12ft, 14ft, 16ft, 18ft, 20ft, 22ft) | $\text{Length (ft)} \times \text{Qty} \times \text{Rate per Foot}$ |
| **`per_bundle`** | Welded Mesh 15m Rolls, Chainlink 15m Rolls, Multiwall 11.5m Rolls | $\text{Number of Rolls} \times \text{Rate per Roll}$ |
| **`per_meter`** | Cut Polycarbonate, Cut Mesh | $\text{Meters} \times \text{Rate per Meter}$ |

---

## 3. Step-by-Step Guide: How to Add a Product

Follow this example to add a new product in the system.

### Example Scenario:
- **Product Name**: *Apollo Square Tube 50x50x2.00mm*
- **Brand**: *Apollo Pipes*
- **Category**: *Apollo Hollow Sections*
- **Subcategory**: *Square Hollow Sections*
- **Size / Dimensions**: `50x50x2.00mm`
- **Unit Weight**: `17.50 kg`
- **Cost / Rate**: `₹ 78.50` per kg

---

### Step-by-Step Instructions:

#### Step 1: Open the Add Product Page
1. Login to the application at `http://localhost:8000/`.
2. On the left navigation sidebar, click **Products $\rightarrow$ Add Product** (URL: `/src/views/products/add_product.php`).

#### Step 2: Fill in Basic Information
- **Product Name**: Enter `Apollo Square Tube 50x50x2.00mm`.
- **SKU**: You can type a custom code (e.g. `APL-SQ-505020`) or click **Auto Generate**.
- **Category**: Select `Apollo Hollow Sections`.
- **Subcategory**: Select `Square Hollow Sections` (optional).
- **Brand**: Select or type `Apollo Tubes`.

#### Step 3: Set Dimensions & Weight
- **Dimensions / Size**: Enter `50x50x2.00mm`.
- **Unit Weight (kg)**: Enter `17.50`.

#### Step 4: Choose the Calculation Method
Click on the card that matches how this item is calculated:
- For this steel tube, select **`⚖️ Weight × Rate / Per Kg`**.
*(Other options: `📦 Per Piece`, `📏 Per Foot`, `🌀 Per Bundle / Roll`, `📐 Per Meter`).*

#### Step 5: Enter Pricing
- **Base Price / Rate (₹)**: Enter `78.50` (this represents ₹ 78.50 per kg).
- **Selling Price (₹)**: Leave blank if you want it to match the base price, or enter a custom markup rate.
- **Tax Rate (%)**: Select or enter your applicable GST (e.g. `18%`).

> **💡 Real-Time Calculation Preview**:
> As soon as you enter the Unit Weight (`17.50 kg`) and Rate (`₹ 78.50/kg`), the system automatically displays:
> $$\text{1 Piece Cost} = 17.50 \text{ kg} \times ₹ 78.50 = ₹ 1,373.75$$

#### Step 6: Inventory & Storage
- **Minimum Alert Stock**: Enter minimum threshold (e.g., `10`).
- **Storage Locations**: Select rack locations (e.g., `Rack A1`) or leave empty to default to `UNASSIGNED`.

#### Step 7: Save
- Click **Save Product**.
- The product will immediately appear in your **Product List** and become available in Purchase Entry and Quotation forms.

---

## 4. How to Use the System in Daily Operations

### Workflow 1: Restocking / Purchase Entry
1. Navigate to **Purchases $\rightarrow$ Purchase Entry** (`/src/views/purchases/purchase_entry.php`).
2. Select the **Supplier** and choose the **Product**.
3. The system will pre-fill the **Unit Weight** and **Unit Rate**.
4. Enter the **Quantity (Pieces)**.
5. If you weighed the bundle on a scale and the total weight is slightly different, enter the **Scale Weight (kg)**. The total purchase invoice updates dynamically.
6. Click **Submit Purchase**. Stock levels in your warehouse update automatically.

### Workflow 2: Creating a Customer Quotation / Bill
1. Navigate to **Quotations $\rightarrow$ Add Quotation** (`/src/views/quotations/create_quotation.php`).
2. Select or enter the **Customer Details**.
3. Add products from the catalog. For weight-based steel, the line item subtotal calculates as:
   $$\text{Subtotal} = \text{Quantity} \times \text{Weight (kg)} \times \text{Rate/kg}$$
4. Review GST, discounts, and terms.
5. Click **Generate Quotation** to print or save the branded PDF letterhead.

### Workflow 3: Cut-Pieces Yard Management
1. Navigate to **Inventory $\rightarrow$ Cut-Pieces** (`/src/views/inventory/cut_pieces.php`).
2. Record any leftover cut lengths (e.g., a 4ft piece remaining from a 20ft pipe).
3. The remnant stays searchable in the system so your sales team can sell it instead of losing it as scrap.

---

## 5. Hostinger Production Deployment Guide

Whenever you want to deploy the latest catalog and schema changes to your live Hostinger website:

1. Log into your **Hostinger Control Panel (hPanel)**.
2. Go to **Databases $\rightarrow$ phpMyAdmin** and select your live database.
3. Click the **Import** tab at the top.
4. Choose the file:
   `c:\WORKSPACE\01_COSMIC_PROJECTS\Fabrication_ Software\hostinger_database_dump.sql`
5. Click **Go** / **Import**.
6. The 579 products, 13 categories, and all subcategories will be imported directly with zero errors.
