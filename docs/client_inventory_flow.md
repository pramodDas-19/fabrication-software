# Understanding Our Fabrication Inventory System

This document outlines how materials move through and are managed in our inventory system, written in simple business terms.

---

## 1. How Our Inventory is Organized

To make items easy to find, track, and manage, our inventory uses a three-level organization structure:

1. **Category**: Broad groupings of materials (for example, *Structural Steel* or *Hardware Supplies*).
2. **Subcategory**: Specific types within a category (for example, *Angles*, *Beams*, or *Screws*).
3. **Product**: The actual individual items you buy, stock, and sell (for example, *3-inch Steel Angle*).

### Warehouse Locations
To keep the physical yard or warehouse organized, **each Subcategory or individual Product is assigned a specific Warehouse Location** (e.g., "Rack A-3" or "Section 4"). This ensures team members always know exactly where to find items or place new shipments.

---

## 2. Inventory Organization Flow Diagram

This diagram shows how categories, locations, measurements, and new stock work together:

```mermaid
graph TD
    %% Inventory Organization
    classDef main fill:#0155ba,stroke:#333,stroke-width:1px,color:#fff;
    classDef loc fill:#28a745,stroke:#333,stroke-width:1px,color:#fff;
    classDef unit fill:#f08030,stroke:#333,stroke-width:1px,color:#fff;
    classDef rule fill:#6f42c1,stroke:#333,stroke-width:1px,color:#fff;

    Cat[1. Category<br/>e.g., Structural Steel]:::main --> SubCat[2. Subcategory<br/>e.g., Angles]:::main
    SubCat --> Prod[3. Product<br/>e.g., 3-inch Steel Angle]:::main

    %% Warehouse Locations
    LocSub[Warehouse Location A<br/>Assigned to Subcategory]:::loc -.->|Locate| SubCat
    LocProd[Warehouse Location B<br/>Assigned to Product]:::loc -.->|Locate| Prod

    %% Measurement Types
    Prod --> M_Weight[Weight<br/>e.g., Kilograms/Tons]:::unit
    Prod --> M_Length[Length<br/>e.g., Running Foot/Meter]:::unit
    Prod --> M_Pieces[Pieces<br/>e.g., Single Item Count]:::unit
    Prod --> M_Combo[Combination<br/>e.g., Count + Weight]:::unit

    %% New Stock & Pricing
    Incoming[New Stock Arrives]:::rule -->|May have different weight or purchase cost| LogStock[Added to Current Stock]:::rule
    LogStock -->|Pricing Rule| UnifiedPrice[New Price Applies to All Existing & New Stock]:::rule
```

---

## 3. Product Measurements

Fabrication materials are diverse, so the system supports four ways of measuring items:

- **By Weight**: Useful for raw plates and heavy steel sheets (e.g., tracked in Kilograms or Tons).
- **By Length**: Used for bars, pipes, and columns (e.g., tracked in Running Feet or Running Meters).
- **By Pieces**: Best for standalone fittings, brackets, and pre-packaged hardware (e.g., tracked by Count).
- **Combinations**: For items that need both counts and physical dimensions (e.g., selling *10 pieces* of steel rods, where the total price depends on the combined weight of those rods).

---

## 4. Restocking and the Unified Pricing Rule

When new shipments arrive from suppliers, two important rules apply to keep billing simple and consistent:

1. **Varying Weight & Cost**: A new batch of products (such as steel channels) might arrive with slightly different unit weights or a different purchase price from the supplier than the ones currently on the shelf.
2. **Unified Pricing**: To prevent confusion during sales, **the latest selling price set for the new stock automatically applies to all existing stock of that product**. This ensures customers are always quoted a single, up-to-date price, rather than different prices for older and newer pieces of the exact same item.
