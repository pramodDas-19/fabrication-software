<?php

if (!class_exists('SQLiteDB')) {

class SQLiteResult implements IteratorAggregate, ArrayAccess, Countable {
    private array $rows;
    private int $pointer = 0;
    public int $num_rows = 0;

    public function __construct(array $rows) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc(): ?array {
        if ($this->pointer < $this->num_rows) {
            return $this->rows[$this->pointer++];
        }
        return null;
    }

    public function fetch_array($mode = MYSQLI_BOTH): ?array {
        return $this->fetch_assoc();
    }

    public function fetch_all($mode = MYSQLI_NUM): array {
        return $this->rows;
    }

    public function fetch_object(): ?object {
        $row = $this->fetch_assoc();
        return $row ? (object)$row : null;
    }

    public function data_seek(int $offset): bool {
        if ($offset >= 0 && $offset < $this->num_rows) {
            $this->pointer = $offset;
            return true;
        }
        return false;
    }

    public function getIterator(): ArrayIterator {
        return new ArrayIterator($this->rows);
    }

    public function offsetExists($offset): bool {
        return isset($this->rows[$offset]);
    }

    public function offsetGet($offset): mixed {
        return $this->rows[$offset] ?? null;
    }

    public function offsetSet($offset, $value): void {}
    public function offsetUnset($offset): void {}

    public function count(): int {
        return $this->num_rows;
    }
}

class SQLiteStatement {
    private ?PDOStatement $stmt;
    private SQLiteDB $db;
    private array $params = [];
    private bool $valid = true;

    public function __construct(?PDOStatement $stmt, SQLiteDB $db) {
        $this->stmt = $stmt;
        $this->db = $db;
        $this->valid = $stmt !== null;
        if (!$this->valid) {
            $this->db->setError('Unable to prepare SQL statement.');
        }
    }

    public function bind_param(string $types, mixed &...$vars): bool {
        if (!$this->valid || $this->stmt === null) {
            $this->db->setError('Cannot bind parameters to an invalid statement.');
            return false;
        }
        $this->params = &$vars;
        return true;
    }

    public function execute(): bool {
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
                $this->db->setInsertId((int)$this->db->getPdo()->lastInsertId());
            }
            return $res;
        } catch (PDOException $e) {
            $this->db->setError($e->getMessage());
            return false;
        }
    }

    public function get_result(): SQLiteResult|bool {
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

    public function close(): bool {
        return true;
    }
}

class SQLiteDB extends mysqli {
    private PDO $pdo;
    private string|int $last_insert_id = 0;
    private string $last_error = '';
    private int $last_errno = 0;

    public function __construct(string $dbPath) {
        $dir = dirname($dbPath);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        $this->pdo = new PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->ensureSchema();
    }

    private function ensureSchema(): void {
        $tables = [
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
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

        try {
            $this->pdo->exec("INSERT OR IGNORE INTO users (email, password, role) VALUES ('admin@example.com', '0192023a7bbd73250516f069df18b500', 'admin')");
        } catch (PDOException $e) {
            $this->setError($e->getMessage());
        }
    }

    public function getPdo(): PDO {
        return $this->pdo;
    }

    private function resetState(): void {
        $this->last_error = '';
        $this->last_errno = 0;
    }

    public function setError(string $message, int $code = 1): void {
        $this->last_error = $message;
        $this->last_errno = $code;
    }

    public function setInsertId(string|int $id): void {
        $this->last_insert_id = $id;
    }

    #[\ReturnTypeWillChange]
    public function query(string $sql, int $result_mode = MYSQLI_STORE_RESULT): SQLiteResult|bool {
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
                    $this->setInsertId((int)$this->pdo->lastInsertId());
                }
                return true;
            }
        } catch (PDOException $e) {
            $this->setError($e->getMessage());
            return false;
        }
    }

    #[\ReturnTypeWillChange]
    public function prepare(string $query): SQLiteStatement|bool {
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

    public function real_escape_string(string $string): string {
        return str_replace("'", "''", $string);
    }

    public function escape_string(string $string): string {
        return $this->real_escape_string($string);
    }

    public function insert_id(): int {
        return (int)$this->last_insert_id;
    }

    public function error(): string {
        return $this->last_error;
    }

    public function errno(): int {
        return $this->last_errno;
    }

    public function begin_transaction(int $flags = 0, ?string $name = null): bool {
        try {
            return $this->pdo->beginTransaction();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function commit(int $flags = 0, ?string $name = null): bool {
        try {
            return $this->pdo->commit();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function rollback(int $flags = 0, ?string $name = null): bool {
        try {
            return $this->pdo->rollBack();
        } catch (PDOException $e) {
            return false;
        }
    }

    #[\ReturnTypeWillChange]
    public function close(): bool {
        return true;
    }
}

$dbPath = __DIR__ . '/../../fabrication_admin.db';
$conn = new SQLiteDB($dbPath);

}
