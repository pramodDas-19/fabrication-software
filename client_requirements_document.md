# BUSINESS REQUIREMENTS DOCUMENT (BRD)
## Smart Inventory & Stock Management System
**Prepared For:** Hardware and Steel Supply Solutions  
**Prepared By:** Systems Consulting Team  
**Date:** July 2026  

---

## 1. Executive Summary & Project Objectives

📦 The primary goal of this project is to design and develop a modern, user-friendly **Inventory & Stock Management System** customized specifically for a high-volume hardware and steel supplier. Serving primarily Business-to-Business (B2B) clients, the system must simplify the complexity of tracking thousands of heavy, multi-variant products.

### Core Business Objectives:
*   **Structured Organization**: Simplify how thousands of structural steels, bars, sheets, and hardware pieces are cataloged.
*   **Intuitive Restocking**: Speed up the process of receiving new inventory from suppliers.
*   **Precision Stock Tracking**: Support multiple measurement units (weight, length, pieces) and track cut-offs/variations.
*   **Smart Financial Control**: Maintain healthy margins through automatic price updates across existing stocks when new purchases occur.
*   **Storage Optimization**: Keep track of exactly where inventory is stored in the yard or warehouse.

---

## 2. Inventory Organization Structure

To prevent clutter and ensure teams can navigate the product lines easily, the system organizes stock using a clear three-tiered hierarchy:

```mermaid
graph TD
    classDef cat fill:#1a5276,stroke:#114,stroke-width:1px,color:#fff;
    classDef subcat fill:#5dade2,stroke:#1a5276,stroke-width:1px,color:#114;
    classDef prod fill:#ebf5fb,stroke:#5dade2,stroke-width:1px,color:#114;

    Category[Category<br/>e.g., Structural Steel]:::cat --> Sub1[Sub-Category<br/>e.g., Channels]:::subcat
    Category --> Sub2[Sub-Category<br/>e.g., Angles]:::subcat

    Sub1 --> ProdA1[Product<br/>e.g., MS Channel 100x50mm]:::prod
    Sub1 --> ProdA2[Product<br/>e.g., C-Channel 75x40mm]:::prod

    Sub2 --> ProdB1[Product<br/>e.g., Equal Angle 50x50x5mm]:::prod
    Sub2 --> ProdB2[Product<br/>e.g., Unequal Angle 75x50x6mm]:::prod
```

### Product Hierarchy Definitions:
*   **Category**: The top-level group representing broad material segments (e.g., *Pipes & Tubes, Fasteners, Flat Sheets*).
*   **Sub-Category**: A specific subdivision of products sharing common traits (e.g., *Mild Steel Pipes, High-Tensile Bolts*).
*   **Product**: The individual stock-keeping item defined by specific dimensions or qualities.

---

## 3. Product Information Profile

Every product in the system will maintain a complete profile so that sales teams, store managers, and drivers have access to identical information:

| Information Field | Purpose & Business Value |
| :--- | :--- |
| **Product Name** | Clear, standard commercial naming. |
| **Product Size** | Standard dimensions (e.g., diameter, gauge, length, width). |
| **Specifications** | Structural grades, standards (e.g., IS 2062, ASTM), or technical dimensions. |
| **Brand** | Manufacturer name (crucial for branded hardware). |
| **Quality / Grade** | Material grade (e.g., Grade A, Mild Steel, Galvanized). |
| **Colour** | For coated roofing sheets, paints, or coloured plastics. |
| **Description** | General notes, application tips, or instructions. |
| **Ordering Instructions** | Specific constraints for ordering (e.g., "Must order in bundles of 5"). |
| **Delivery Instructions** | Handling details (e.g., "Requires crane unloading", "Fragile threads"). |
| **Product Images** | Visual verification to prevent pick errors (Future-Ready slot). |

---

## 4. Product Measurement & Calculation Methods

Steel and hardware materials are sold in diverse units. The system natively supports three primary calculation methods:

### ⚙️ Method 1: Per Piece (Individual Units)
*   **Application**: Items bought and sold as discrete units (e.g., *Nuts, Bolts, Welding Rod Boxes, Roofing Sheets*).
*   **Batch Weight Tracking**: For heavy items sold by the piece, the system supports tracking weight fluctuations from batch to batch.

> [!NOTE]  
> **Business Rule: Batch Weight Variance**  
> If you purchase 10 steel rods today, they might weigh **55 kg** each. A new shipment of the exact same rod next week might weigh **57 kg** each due to manufacturing tolerances. The system tracks these weight differences on the backend while treating them as the same product code.

---

### 📏 Method 2: Per Running Meter
*   **Application**: Long structural materials like *Pipes, Channels, Angles, and Sections*.
*   **Dual-Sale Support**: Allows selling by the exact running meter or as a full standard piece (e.g., a standard 6-meter pipe).
*   **Cut-Piece Tracking**: Crucial for steel yards, this tracks remaining materials after cutting.

> [!TIP]  
> **Example: Cut-Piece Flow**  
> 1. A customer requests a **2-meter** length from a standard **6-meter** pipe.  
> 2. The salesperson logs the purchase.  
> 3. The system automatically updates the inventory: **1 piece sold (2m)** and logs a **4-meter cut piece** remaining in stock for future sales.

---

### 📐 Method 3: Per Running Feet
*   **Application**: Materials customized to exact lengths requested by customers, where pricing depends heavily on material attributes:
    *   *Size and Thickness*
    *   *Quality and Grade*
    *   *Colour and Variations*

#### Managing Variations
Multiple distinct products belong to the same family but are priced independently based on variations (Length, Weight, Color, Thickness, Size).
*   *Example*: **MS Pipe** (available in lengths of *18 Feet*, *20 Feet*, or *24 Feet*) is managed under one unified product code with different pricing per variation.

---

## 5. Warehouse Location Management

To ensure logistics staff can quickly locate materials, the warehouse and yard are divided into coordinates:

```
┌──────────────────────────────────────────────┐
│                  MAIN YARD                   │
│   Row A (Steel Pipes)   -  Location A1, A2, A3│
│   Row B (Fasteners)     -  Location B1, B2, B3│
│   Row C (Plates/Sheets) -  Location C1, C2, C3│
└──────────────────────────────────────────────┘
```

*   **Location Assignment**: Every product is assigned a specific location (e.g., *Steel Pipes -> Row A3*, *M12 Bolts -> Row B2*).
*   **Flexible Relocation**: Managers can easily edit the location profile in the system whenever inventory is physically moved around the yard.

---

## 6. Stock Replenishment & Purchasing Flow

When a new shipment is received from a supplier, the system guides the receiver through an intuitive step-by-step logging workflow to ensure no data is missed:

```mermaid
flowchart TD
    classDef start fill:#f9e79f,stroke:#f39c12,stroke-width:1px,color:#114;
    classDef step fill:#ebf5fb,stroke:#5dade2,stroke-width:1px,color:#114;
    classDef finish fill:#d4efdf,stroke:#27ae60,stroke-width:1px,color:#114;

    A([1. Receive Supplier Shipment]):::start --> B[2. Open Purchase Entry Screen]:::step
    B --> C[3. Select Category]:::step
    C --> D[4. Select Sub-Category]:::step
    D --> E[5. Select Product & Variation]:::step
    E --> F[6. Enter Quantity Received]:::step
    F --> G[7. Enter Total Weight]:::step
    G --> H[8. Enter Purchase Cost]:::step
    H --> I[9. Assign Storage Location]:::step
    I --> J[10. Save and Commit Stock]:::step
    J --> K([11. Stock Levels Updated & Pricing Unified]):::finish
```

---

## 7. Business Logic: Unified Pricing Rule

To protect business margins and simplify client billing, the system applies a unified pricing ruleset across all matching inventory when costs change:

```
CURRENT INVENTORY
┌────────────────────────────────┐
│ Old Stock: 100 Pieces          │
│ Cost: ₹100                     │
└────────────────────────────────┘
               │
               ▼ New Shipment Received: 100 Pieces @ ₹110 Cost
┌────────────────────────────────┐
│ New Stock: 100 Pieces          │
│ Cost: ₹110                     │
└────────────────────────────────┘
               │
               ▼ SYSTEM AUTOMATICALLY UNIFIES PRICING
┌────────────────────────────────┐
│ TOTAL STOCK AVAILABLE: 200 Pcs │
│ UNIFIED SELLING PRICE: ₹110    │
└────────────────────────────────┘
```

> [!IMPORTANT]  
> **Pricing Rule: Latest Price Trumps Old Price**  
> If new stock is purchased at a higher rate, the entire warehouse inventory for that specific item immediately adopts the new, updated selling price. Older items are never sold at the previous, cheaper price once new stock has been logged into the system.

### Flexible Receiving Locations
When new stock arrives, it does not have to be stored in the same place as the old stock. During the Purchase Entry flow, workers can update the storage location (e.g., storing the new batch in **Location B2** while the remaining old stock sits in **Location A1**).

---

## 8. Product Card (Information Display)

Staff members checking a product in the system will see an easy-to-read dashboard showing all fields:

```
┌────────────────────────────────────────────────────────────────────────┐
│  MS CHANNEL 100x50mm                                                    │
│  [Structural Steel] > [Channels]                                       │
│                                                                        │
│  • Measurement Method: Per Running Meter                               │
│  • Standard Size: 6.0 Meters                                           │
│  • Weight per Piece: 57.0 kg                                           │
│  • Current Price: ₹4,500 per Piece                                     │
│  • Available Inventory: 120 Pieces (Total: 720 meters)                 │
│  • Storage Location: A3 (Steel Yard East)                              │
│                                                                        │
│  Description: Premium hot-rolled structural steel channel.             │
│  Specifications: IS 2062 Grade E250                                    │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 9. Comprehensive Business Workflow

The diagram below maps the complete lifecycle of materials, from the supplier's warehouse to client invoicing:

```mermaid
graph LR
    classDef supplier fill:#fadbd8,stroke:#e74c3c,stroke-width:1px,color:#114;
    classDef erp fill:#d6eaf8,stroke:#3498db,stroke-width:1px,color:#114;
    classDef sales fill:#d5f5e3,stroke:#2ecc71,stroke-width:1px,color:#114;

    Supplier[Supplier Delivery]:::supplier --> Purchase[Purchase Entry Log]:::erp
    
    subgraph "ERP Inventory & Warehouse Management"
        Purchase --> Cat[Assign Category & Subcategory]:::erp
        Cat --> Prod[Assign Product & Variation]:::erp
        Prod --> Loc[Assign Storage Location]:::erp
        Loc --> UpdateStock[Stock Levels Updated]:::erp
        UpdateStock --> UpdatePrice[Price Unified to Latest Cost]:::erp
    end

    UpdatePrice --> Showroom[Sales / Quotation Screen]:::sales
    Showroom --> Invoice[Client Invoice Created]:::sales
    Invoice --> Delivery[Stock Dispatched to Client]:::sales
```
