PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    user_code TEXT UNIQUE,
    email TEXT UNIQUE,
    password TEXT,
    role TEXT,
    status TEXT DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    phone TEXT,
    company TEXT,
    contact_person TEXT,
    address TEXT,
    additional_info TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS category (
    cid INTEGER PRIMARY KEY AUTOINCREMENT,
    category_name TEXT
);

CREATE TABLE IF NOT EXISTS categories (
    category_id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_name TEXT UNIQUE,
    description TEXT
);

CREATE TABLE IF NOT EXISTS subcategories (
    subcategory_id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER,
    subcategory_name TEXT,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE IF NOT EXISTS products (
    product_id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER,
    subcategory_id INTEGER,
    product_name TEXT,
    calculation_mode TEXT,
    brand_name TEXT,
    quantity INTEGER DEFAULT 0,
    weight TEXT,
    size TEXT,
    rate REAL,
    image TEXT,
    location_code TEXT,
    quality_grade TEXT,
    standard_size TEXT,
    specifications TEXT,
    colour TEXT,
    base_price REAL,
    price_unit TEXT,
    description TEXT,
    ordering_instructions TEXT,
    delivery_instructions TEXT,
    zone TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS purchase_invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    purchase_id INTEGER,
    invoice_number TEXT,
    invoice_no TEXT,
    invoice_date DATE,
    supplier_name TEXT,
    party_name TEXT,
    delivery_details TEXT,
    driver_name TEXT,
    vehicle_no TEXT,
    driver_contact TEXT,
    total_amount REAL,
    grand_total REAL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS purchase_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER,
    purchase_invoice_id INTEGER,
    product_id INTEGER,
    mode TEXT,
    quantity INTEGER,
    weight REAL,
    size TEXT,
    base_price REAL,
    adjustment REAL DEFAULT 0,
    final_price REAL,
    rate REAL,
    amount REAL,
    total REAL,
    additional_info TEXT,
    FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id)
);

CREATE TABLE IF NOT EXISTS quotations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER,
    quotation_number TEXT,
    quotation_date DATE,
    total_amount REAL,
    margin_percent REAL DEFAULT 0,
    discount_percent REAL DEFAULT 0,
    grand_total REAL,
    status TEXT DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE IF NOT EXISTS quotation_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    quotation_id INTEGER,
    product_id INTEGER,
    mode TEXT,
    quantity INTEGER,
    weight REAL,
    size TEXT,
    rate REAL,
    total REAL,
    amount REAL,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id)
);

CREATE TABLE IF NOT EXISTS quotation_followups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    quotation_id INTEGER,
    followup_date DATE,
    method TEXT,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS stock_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER,
    stock_type TEXT,
    quantity INTEGER,
    remarks TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products1 (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_name TEXT,
    calculation_mode TEXT,
    weight TEXT,
    rate REAL,
    category TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products3 (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_name TEXT,
    mode_of_calculation TEXT,
    price REAL,
    quantity INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS warehouse_locations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    location_code TEXT UNIQUE,
    row_name TEXT,
    capacity INTEGER DEFAULT 500,
    used_units INTEGER DEFAULT 0,
    description TEXT,
    status TEXT DEFAULT 'empty',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_locations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER,
    location_id INTEGER,
    location_code TEXT,
    quantity INTEGER DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    FOREIGN KEY (location_id) REFERENCES warehouse_locations(id)
);

CREATE TABLE IF NOT EXISTS product_variations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER,
    variation_name TEXT,
    length TEXT,
    thickness TEXT,
    size TEXT,
    color TEXT,
    rate REAL,
    stock_quantity INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

CREATE TABLE IF NOT EXISTS cut_pieces (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER,
    original_length REAL,
    remaining_length REAL,
    quantity INTEGER DEFAULT 1,
    location_code TEXT,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);
