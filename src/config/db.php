<?php
date_default_timezone_set('Asia/Kolkata');

if (!class_exists('SQLiteDB')) {

    class SQLiteResult implements IteratorAggregate, ArrayAccess, Countable
    {
        private array $rows;
        private int $pointer = 0;
        public int $num_rows = 0;

        public function __construct(array $rows)
        {
            $this->rows = array_values($rows);
            $this->num_rows = count($this->rows);
        }

        public function num_rows(): int
        {
            return $this->num_rows;
        }

        public function fetch_assoc(): ?array
        {
            if ($this->pointer < $this->num_rows) {
                return $this->rows[$this->pointer++];
            }
            return null;
        }

        public function fetch_array($mode = MYSQLI_BOTH): ?array
        {
            return $this->fetch_assoc();
        }

        public function fetch_all($mode = MYSQLI_NUM): array
        {
            return $this->rows;
        }

        public function fetch_object(): ?object
        {
            $row = $this->fetch_assoc();
            return $row ? (object) $row : null;
        }

        public function data_seek(int $offset): bool
        {
            if ($offset >= 0 && $offset < $this->num_rows) {
                $this->pointer = $offset;
                return true;
            }
            return false;
        }

        public function getIterator(): ArrayIterator
        {
            return new ArrayIterator($this->rows);
        }

        public function offsetExists($offset): bool
        {
            return isset($this->rows[$offset]);
        }

        public function offsetGet($offset): mixed
        {
            return $this->rows[$offset] ?? null;
        }

        public function offsetSet($offset, $value): void
        {
        }
        public function offsetUnset($offset): void
        {
        }

        public function count(): int
        {
            return $this->num_rows;
        }
    }

    class SQLiteStatement
    {
        private ?PDOStatement $stmt;
        private SQLiteDB $db;
        private array $params = [];
        private bool $valid = true;

        public function __construct(?PDOStatement $stmt, SQLiteDB $db)
        {
            $this->stmt = $stmt;
            $this->db = $db;
            $this->valid = $stmt !== null;
            if (!$this->valid) {
                $this->db->setError('Unable to prepare SQL statement.');
            }
        }

        public function bind_param(string $types, mixed &...$vars): bool
        {
            if (!$this->valid || $this->stmt === null) {
                $this->db->setError('Cannot bind parameters to an invalid statement.');
                return false;
            }
            $this->params = &$vars;
            return true;
        }

        public function execute(): bool
        {
            if (!$this->valid || $this->stmt === null) {
                $this->db->setError('Cannot execute an invalid statement.');
                return false;
            }

            try {
                $execParams = [];
                foreach ($this->params as $k => &$v) {
                    $execParams[] = $v;
                }
                $res = $this->stmt->execute($execParams);
                if (preg_match('/^INSERT/i', trim($this->stmt->queryString))) {
                    $this->db->setInsertId((int) $this->db->getPdo()->lastInsertId());
                }
                return $res;
            } catch (PDOException $e) {
                $this->db->setError($e->getMessage());
                return false;
            }
        }

        public function get_result(): SQLiteResult|bool
        {
            if (!$this->valid || $this->stmt === null) {
                $this->db->setError('Cannot read results from an invalid statement.');
                return false;
            }

            try {
                $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
                return new SQLiteResult($rows);
            } catch (PDOException $e) {
                $this->db->setError($e->getMessage());
                return false;
            }
        }

        public function close(): bool
        {
            return true;
        }
    }

    class SQLiteDB extends mysqli
    {
        private PDO $pdo;
        private string|int $last_insert_id = 0;
        private string $last_error = '';
        private int $last_errno = 0;

        public function __construct(string $dbPath)
        {
            $dir = dirname($dbPath);
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }
            $this->pdo = new PDO('sqlite:' . $dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
            $this->ensureSchema();
        }

        private function ensureSchema(): void
        {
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
                contact_person TEXT,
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
                "CREATE TABLE IF NOT EXISTS subcategories (
                subcategory_id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER,
                subcategory_name TEXT,
                description TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (category_id) REFERENCES categories(category_id)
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
                margin_percent REAL DEFAULT 0,
                discount_percent REAL DEFAULT 0,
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
                base_price REAL,
                adjustment REAL DEFAULT 0,
                final_price REAL,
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
            )",
                "CREATE TABLE IF NOT EXISTS products1 (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_name TEXT,
                calculation_mode TEXT,
                weight TEXT,
                rate REAL,
                category TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
                "CREATE TABLE IF NOT EXISTS products3 (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_name TEXT,
                mode_of_calculation TEXT,
                price REAL,
                quantity INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
                "CREATE TABLE IF NOT EXISTS warehouse_locations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                location_code TEXT UNIQUE,
                row_name TEXT,
                capacity INTEGER DEFAULT 500,
                used_units INTEGER DEFAULT 0,
                description TEXT,
                status TEXT DEFAULT 'empty',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
                "CREATE TABLE IF NOT EXISTS product_locations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER,
                location_id INTEGER,
                location_code TEXT,
                quantity INTEGER DEFAULT 0,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(product_id),
                FOREIGN KEY (location_id) REFERENCES warehouse_locations(id)
            )",
                "CREATE TABLE IF NOT EXISTS product_variations (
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
            )",
                "CREATE TABLE IF NOT EXISTS cut_pieces (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER,
                original_length REAL,
                remaining_length REAL,
                quantity INTEGER DEFAULT 1,
                location_code TEXT,
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(product_id)
            )"
            ];

            foreach ($tables as $sql) {
                try {
                    $this->pdo->exec($sql);
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        $this->setError($e->getMessage());
                    }
                }
            }

            // Migration check for quotation item pricing columns
            try {
                $cols = $this->pdo->query("PRAGMA table_info(quotation_items)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                $extraCols = [
                    'base_price' => 'REAL',
                    'adjustment' => 'REAL DEFAULT 0',
                    'final_price' => 'REAL'
                ];
                foreach ($extraCols as $colName => $colType) {
                    if (!in_array($colName, $existingCols, true)) {
                        $this->pdo->exec("ALTER TABLE quotation_items ADD COLUMN $colName $colType");
                    }
                }
            } catch (PDOException $e) {
                // Ignore if columns already exist
            }

            // Migration check for quotation total adjustment columns
            try {
                $cols = $this->pdo->query("PRAGMA table_info(quotations)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                $extraCols = [
                    'margin_percent' => 'REAL DEFAULT 0',
                    'discount_percent' => 'REAL DEFAULT 0'
                ];
                foreach ($extraCols as $colName => $colType) {
                    if (!in_array($colName, $existingCols, true)) {
                        $this->pdo->exec("ALTER TABLE quotations ADD COLUMN $colName $colType");
                    }
                }
            } catch (PDOException $e) {
                // Ignore if columns already exist
            }

            // Migration check for invoice terms & approval columns on purchase_invoices table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(purchase_invoices)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                $extraCols = [
                    'payment_terms' => 'TEXT',
                    'due_date' => 'DATE',
                    'tax_rate' => 'REAL DEFAULT 0',
                    'discount' => 'REAL DEFAULT 0',
                    'net_amount' => 'REAL DEFAULT 0',
                    'approval_status' => "TEXT DEFAULT 'approved'"
                ];
                foreach ($extraCols as $colName => $colType) {
                    if (!in_array($colName, $existingCols, true)) {
                        $this->pdo->exec("ALTER TABLE purchase_invoices ADD COLUMN $colName $colType");
                    }
                }
            } catch (PDOException $e) {
                // Ignore if columns already exist
            }

            // Migration check for created_by and transport_charges columns on quotations table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(quotations)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                if (!in_array('created_by', $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE quotations ADD COLUMN created_by INTEGER REFERENCES users(id)");
                }
                if (!in_array('transport_charges', $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE quotations ADD COLUMN transport_charges REAL DEFAULT 0");
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Migration check for delivery_status and transport_charges columns on sales_invoices table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(sales_invoices)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                if (!in_array('delivery_status', $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE sales_invoices ADD COLUMN delivery_status TEXT DEFAULT 'pending'");
                }
                if (!in_array('transport_charges', $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE sales_invoices ADD COLUMN transport_charges REAL DEFAULT 0");
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Migration check for contact_person column on customers table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(customers)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                if (!in_array('contact_person', $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE customers ADD COLUMN contact_person TEXT");
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Migration check for location_code column on products table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(products)")->fetchAll(PDO::FETCH_ASSOC);
                $hasLoc = false;
                foreach ($cols as $col) {
                    if (($col['name'] ?? '') === 'location_code') {
                        $hasLoc = true;
                        break;
                    }
                }
                if (!$hasLoc) {
                    $this->pdo->exec("ALTER TABLE products ADD COLUMN location_code TEXT");
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Migration check for extended profile columns on products table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(products)")->fetchAll(PDO::FETCH_ASSOC);
                $existingCols = array_column($cols, 'name');
                $extraCols = [
                    'size' => 'TEXT',
                    'subcategory_id' => 'INTEGER',
                    'quality_grade' => 'TEXT',
                    'standard_size' => 'TEXT',
                    'specifications' => 'TEXT',
                    'colour' => 'TEXT',
                    'base_price' => 'REAL',
                    'price_unit' => 'TEXT',
                    'description' => 'TEXT',
                    'ordering_instructions' => 'TEXT',
                    'delivery_instructions' => 'TEXT',
                    'zone' => 'TEXT'
                ];
                foreach ($extraCols as $colName => $colType) {
                    if (!in_array($colName, $existingCols, true)) {
                        $this->pdo->exec("ALTER TABLE products ADD COLUMN $colName $colType");
                    }
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Migration check for description column on categories table
            try {
                $cols = $this->pdo->query("PRAGMA table_info(categories)")->fetchAll(PDO::FETCH_ASSOC);
                $hasDesc = false;
                foreach ($cols as $col) {
                    if (($col['name'] ?? '') === 'description') {
                        $hasDesc = true;
                        break;
                    }
                }
                if (!$hasDesc) {
                    $this->pdo->exec("ALTER TABLE categories ADD COLUMN description TEXT");
                }
            } catch (PDOException $e) {
                // Ignore if column already exists
            }

            // Seed default admin user
            try {
                $this->pdo->exec("INSERT OR IGNORE INTO users (name, email, password, role) VALUES ('Admin', 'admin@example.com', '0192023a7bbd73250516f069df18b500', 'admin')");
            } catch (PDOException $e) {
                $this->setError($e->getMessage());
            }

            // Add and backfill stable user columns (name, status, user_code) for existing accounts.
            try {
                $userCols = $this->pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
                $existingUserCols = array_column($userCols, 'name');
                if (!in_array('name', $existingUserCols, true)) {
                    $this->pdo->exec("ALTER TABLE users ADD COLUMN name TEXT");
                    $this->pdo->exec("UPDATE users SET name = 'Admin' WHERE role = 'admin' AND (name IS NULL OR name = '')");
                }
                if (!in_array('status', $existingUserCols, true)) {
                    $this->pdo->exec("ALTER TABLE users ADD COLUMN status TEXT DEFAULT 'active'");
                    $this->pdo->exec("UPDATE users SET status = 'active' WHERE status IS NULL OR status = ''");
                }
                if (!in_array('user_code', $existingUserCols, true)) {
                    $this->pdo->exec("ALTER TABLE users ADD COLUMN user_code TEXT");
                }

                $this->pdo->exec("UPDATE users SET status = 'active' WHERE status IS NULL OR status = ''");
                $this->pdo->exec("UPDATE users SET name = 'Admin' WHERE (name IS NULL OR name = '') AND role = 'admin'");

                $users = $this->pdo->query("SELECT id, name, user_code FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
                $usedCodes = [];
                $updateUserCode = $this->pdo->prepare("UPDATE users SET user_code = ? WHERE id = ?");
                foreach ($users as $user) {
                    $userCode = trim((string) ($user['user_code'] ?? ''));
                    if ($userCode === '' || isset($usedCodes[strtolower($userCode)])) {
                        $nameCode = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) ($user['name'] ?? '')));
                        $baseCode = substr($nameCode, 0, 3) ?: 'adm';
                        $userCode = $baseCode;
                        $suffix = 2;
                        while (isset($usedCodes[strtolower($userCode)])) {
                            $userCode = $baseCode . $suffix;
                            $suffix++;
                        }
                        $updateUserCode->execute([$userCode, (int) $user['id']]);
                    }
                    $usedCodes[strtolower($userCode)] = true;
                }
                $this->pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_users_user_code ON users(user_code)");
            } catch (PDOException $e) {
                $this->setError($e->getMessage());
            }

            // Seed default warehouse locations if empty
            try {
                $locCount = (int) $this->pdo->query("SELECT COUNT(*) FROM warehouse_locations")->fetchColumn();
                if ($locCount === 0) {
                    $defaultLocs = [
                        ['A1', 'Row A - Steel Pipes', 500, 0, 'Occupied with standard steel pipes', 'occupied'],
                        ['A2', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS pipes', 'empty'],
                        ['A3', 'Row A - Steel Pipes', 400, 250, 'Seamless pipes and hollow sections', 'partial'],
                        ['B1', 'Row B - Fasteners', 1000, 800, 'High tensile bolts, nuts and washers', 'occupied'],
                        ['B2', 'Row B - Fasteners', 1000, 0, 'Anchor bolts and threaded rods', 'empty'],
                        ['B3', 'Row B - Fasteners', 1000, 450, 'Stainless steel hardware fittings', 'partial'],
                        ['C1', 'Row C - Plates/Sheets', 300, 300, 'Hot rolled and cold rolled sheets', 'occupied'],
                        ['C2', 'Row C - Plates/Sheets', 300, 0, 'Chequered plates and galvanized sheets', 'empty'],
                        ['C3', 'Row C - Plates/Sheets', 300, 120, 'Coated roofing sheets', 'partial'],
                        ['D1', 'Row D - Angles & Channels', 600, 600, 'Heavy MS Channels (100x50mm)', 'occupied'],
                        ['D2', 'Row D - Angles & Channels', 600, 0, 'Equal and unequal steel angles', 'empty'],
                        ['D3', 'Row D - Angles & Channels', 600, 200, 'T-bars and beam sections', 'partial']
                    ];
                    $stmt = $this->pdo->prepare("INSERT INTO warehouse_locations (location_code, row_name, capacity, used_units, description, status) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($defaultLocs as $loc) {
                        $stmt->execute($loc);
                    }
                }
            } catch (PDOException $e) {
                $this->setError($e->getMessage());
            }
        }

        public function getPdo(): PDO
        {
            return $this->pdo;
        }

        private function resetState(): void
        {
            $this->last_error = '';
            $this->last_errno = 0;
        }

        public function setError(string $message, int $code = 1): void
        {
            $this->last_error = $message;
            $this->last_errno = $code;
        }

        public function setInsertId(string|int $id): void
        {
            $this->last_insert_id = $id;
        }

        #[\ReturnTypeWillChange]
        public function query(string $sql, int $result_mode = MYSQLI_STORE_RESULT): SQLiteResult|bool
        {
            $this->resetState();
            try {
                $trimmed = trim($sql);
                $trimmed = preg_replace('/\bINSERT\s+IGNORE\b/i', 'INSERT OR IGNORE', $trimmed);
                $trimmed = preg_replace('/\bNOW\(\)/i', "DATETIME('now')", $trimmed);

                $isSelect = preg_match('/^(SELECT|EXPLAIN|PRAGMA|SHOW)/i', $trimmed);

                if ($isSelect) {
                    $stmt = $this->pdo->query($trimmed);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    return new SQLiteResult($rows);
                } else {
                    $affected = $this->pdo->exec($trimmed);
                    if (preg_match('/^INSERT/i', $trimmed)) {
                        $this->setInsertId((int) $this->pdo->lastInsertId());
                    }
                    return true;
                }
            } catch (PDOException $e) {
                $this->setError($e->getMessage());
                return false;
            }
        }

        #[\ReturnTypeWillChange]
        public function prepare(string $query): SQLiteStatement|bool
        {
            $this->resetState();
            try {
                $sql = preg_replace('/\bINSERT\s+IGNORE\b/i', 'INSERT OR IGNORE', $query);
                $sql = preg_replace('/\bNOW\(\)/i', "DATETIME('now')", $sql);
                $stmt = $this->pdo->prepare($sql);
                if ($stmt === false) {
                    $errorInfo = $this->pdo->errorInfo();
                    $this->setError($errorInfo[2] ?? 'Unable to prepare statement.');
                    return new SQLiteStatement(null, $this);
                }
                return new SQLiteStatement($stmt, $this);
            } catch (PDOException $e) {
                $this->setError($e->getMessage());
                return new SQLiteStatement(null, $this);
            }
        }

        public function real_escape_string(string $string): string
        {
            return str_replace("'", "''", $string);
        }

        public function escape_string(string $string): string
        {
            return $this->real_escape_string($string);
        }

        public function insert_id(): int
        {
            return (int) $this->last_insert_id;
        }

        public function error(): string
        {
            return $this->last_error;
        }

        public function errno(): int
        {
            return $this->last_errno;
        }

        public function begin_transaction(int $flags = 0, ?string $name = null): bool
        {
            try {
                return $this->pdo->beginTransaction();
            } catch (PDOException $e) {
                return false;
            }
        }

        public function commit(int $flags = 0, ?string $name = null): bool
        {
            try {
                return $this->pdo->commit();
            } catch (PDOException $e) {
                return false;
            }
        }

        public function rollback(int $flags = 0, ?string $name = null): bool
        {
            try {
                return $this->pdo->rollBack();
            } catch (PDOException $e) {
                return false;
            }
        }

        #[\ReturnTypeWillChange]
        public function close(): bool
        {
            return true;
        }
    }

    $dbPath = __DIR__ . '/../../fabrication_admin.db';
    $conn = new SQLiteDB($dbPath);

}
