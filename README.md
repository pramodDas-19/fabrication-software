# 🏭 OM SAI STEEL & HARDWARE — FABRICATION MANAGEMENT SYSTEM

Comprehensive inventory, procurement, and quotation billing software tailored for steel fabrication, roofing, and hardware distribution.

---

## 🚀 Quick Start (Local Development)

```powershell
# 1. Start built-in PHP development server
php -S localhost:8000 router.php
```

Open your browser at **`http://localhost:8000`**

### Default Logins:
- **Admin**: `admin@example.com` / `admin123`
- **Sales**: `sales@example.com` / `sales123`
- **Warehouse**: `warehouse@example.com` / `warehouse123`

---

## 📚 Project Documentation (`docs/`)

All system manuals, technical specifications, and guides are organized inside the [docs/](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs) directory:

- 📖 **[docs/SYSTEM_USAGE_AND_PRODUCT_GUIDE.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/SYSTEM_USAGE_AND_PRODUCT_GUIDE.md)**: Product creation guide, calculation methods (`weight_x_cost`, `per_foot`, etc.), and daily workflows.
- 📋 **[docs/USER_MANUAL.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/USER_MANUAL.md)**: End-to-end user testing guide & user manual.
- 📝 **[docs/client_requirements_document.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/client_requirements_document.md)**: Original client requirements specification.
- 🔄 **[docs/client_inventory_flow.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/client_inventory_flow.md)**: Warehouse stock movement & lifecycle flow.
- 📌 **[docs/PROJECT_REMAINING_TASKS.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/PROJECT_REMAINING_TASKS.md)**: Feature checklist and progress tracking.
- 🤖 **[docs/AI_RULES.md](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/docs/AI_RULES.md)**: Architectural guidelines and coding standards.

---

## 🗄️ Database & Deployment

- **Active Local Database**: `fabrication_admin.db` (SQLite)
- **Database Backups & Dumps**: [database/](file:///c:/WORKSPACE/01_COSMIC_PROJECTS/Fabrication_%20Software/database)
  - `database/hostinger_latest_dump_20261014.sql` (Today's fresh complete dump with all 579 products)
  - `database/hostinger_database_dump.sql` (Latest export ready for Hostinger phpMyAdmin)
  - `database/database_schema.sql` (Original table definitions)

