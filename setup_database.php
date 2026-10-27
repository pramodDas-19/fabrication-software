<?php
require 'src/config/db.php';

// Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        user_code TEXT UNIQUE,
        email TEXT UNIQUE,
        password TEXT,
        role TEXT,
        status TEXT DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS customers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        phone TEXT,
        company TEXT,
        address TEXT,
        additional_info TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS category (
        cid INTEGER PRIMARY KEY AUTOINCREMENT,
        category_name TEXT
    )",
    "CREATE TABLE IF NOT EXISTS categories (
        category_id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_name TEXT UNIQUE
    )",
    "CREATE TABLE IF NOT EXISTS products (
        product_id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER,
        product_name TEXT,
        calculation_mode TEXT,
        brand_name TEXT,
        quantity INTEGER DEFAULT 0,
        weight TEXT,
        size TEXT,
        rate REAL,
        image TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS purchase_invoices (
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
    )",
    "CREATE TABLE IF NOT EXISTS purchase_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_id INTEGER,
        purchase_invoice_id INTEGER,
        product_id INTEGER,
        mode TEXT,
        quantity INTEGER,
        weight REAL,
        size TEXT,
        rate REAL,
        amount REAL,
        total REAL,
        additional_info TEXT,
        FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id)
    )",
    "CREATE TABLE IF NOT EXISTS quotations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER,
        quotation_number TEXT,
        quotation_date DATE,
        total_amount REAL,
        grand_total REAL,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id)
    )",
    "CREATE TABLE IF NOT EXISTS quotation_items (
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
    )",
    "CREATE TABLE IF NOT EXISTS quotation_followups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        quotation_id INTEGER,
        followup_date DATE,
        method TEXT,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS stock_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER,
        stock_type TEXT,
        quantity INTEGER,
        remarks TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $sql) {
    try {
        $conn->query($sql);
        echo "Table processed successfully\n";
    } catch (Exception $e) {
        echo "Error processing table: " . $e->getMessage() . "\n";
    }
}

// Insert default admin user (password: admin123 - md5)
try {
    $conn->query("INSERT OR IGNORE INTO users (email, password, role) VALUES ('admin@example.com', '" . md5('admin123') . "', 'admin')");
    echo "Default admin user created (email: admin@example.com, password: admin123)\n";
} catch (Exception $e) {
    echo "Error creating admin user: " . $e->getMessage() . "\n";
}

echo "Database setup complete!\n";
?>
