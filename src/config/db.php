<?php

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
    private PDOStatement $stmt;
    private SQLiteDB $db;
    private array $params = [];

    public function __construct(PDOStatement $stmt, SQLiteDB $db) {
        $this->stmt = $stmt;
        $this->db = $db;
    }

    public function bind_param(string $types, mixed &...$vars): bool {
        $this->params = &$vars;
        return true;
    }

    public function execute(): bool {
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
            return new SQLiteStatement($stmt, $this);
        } catch (PDOException $e) {
            $this->setError($e->getMessage());
            return false;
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
