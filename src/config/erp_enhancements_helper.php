<?php
/**
 * Shared schema auto-setup & activity logging helper for Follow-Ups,
 * Activity Logs, and Sales Invoice Returns (SQLite + MySQL compatible).
 */
function isSqliteConn($conn) {
    return (stripos(get_class($conn), 'sqlite') !== false);
}

function fixSqliteNullIdTable($conn, $tableName, $createSql) {
    $meta = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='$tableName' LIMIT 1");
    if ($meta && $row = $meta->fetch_assoc()) {
        $sqlDef = strtoupper((string)$row['sql']);
        if (strpos($sqlDef, 'AUTOINCREMENT') === false) {
            $tmp = $tableName . '_old_tmp';
            @$conn->query("ALTER TABLE $tableName RENAME TO $tmp");
            @$conn->query($createSql);
            // Copy existing rows, using rowid as id if id was NULL
            $colsRes = $conn->query("PRAGMA table_info($tmp)");
            $cols = [];
            if ($colsRes) {
                while ($c = $colsRes->fetch_assoc()) {
                    if ($c['name'] !== 'id') $cols[] = $c['name'];
                }
            }
            if (!empty($cols)) {
                $colList = implode(', ', $cols);
                @$conn->query("INSERT INTO $tableName (id, $colList) SELECT COALESCE(id, rowid), $colList FROM $tmp");
            }
            @$conn->query("DROP TABLE IF EXISTS $tmp");
        }
    }
}

function ensureErpEnhancementTables($conn) {
    static $done = false;
    if ($done) return;
    $done = true;

    $isSqlite = isSqliteConn($conn);
    $pk = $isSqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $dt = 'DATETIME DEFAULT CURRENT_TIMESTAMP';

    // 1. Extend quotation_followups with status, assigned_to, updated_at
    $chkStatus = @$conn->query("SELECT status FROM quotation_followups LIMIT 1");
    if (!$chkStatus) {
        @$conn->query("ALTER TABLE quotation_followups ADD COLUMN status VARCHAR(50) DEFAULT 'Pending'");
    }
    $chkAssigned = @$conn->query("SELECT assigned_to FROM quotation_followups LIMIT 1");
    if (!$chkAssigned) {
        @$conn->query("ALTER TABLE quotation_followups ADD COLUMN assigned_to INT DEFAULT 0");
    }
    $chkUpd = @$conn->query("SELECT updated_at FROM quotation_followups LIMIT 1");
    if (!$chkUpd) {
        @$conn->query("ALTER TABLE quotation_followups ADD COLUMN updated_at DATETIME NULL");
    }

    // 2. Follow-Up History table
    $sqlFuHist = "CREATE TABLE IF NOT EXISTS followup_history (
        id $pk,
        followup_id INT,
        quotation_id INT,
        user_id INT,
        user_name VARCHAR(150),
        previous_status VARCHAR(50),
        new_status VARCHAR(50),
        previous_date VARCHAR(30),
        new_date VARCHAR(30),
        remarks TEXT,
        created_at $dt
    )";
    @$conn->query($sqlFuHist);

    // 3. Activity Logs table
    $sqlActLogs = "CREATE TABLE IF NOT EXISTS activity_logs (
        id $pk,
        user_id INT,
        user_name VARCHAR(150),
        module VARCHAR(100),
        activity VARCHAR(255),
        previous_value TEXT,
        updated_value TEXT,
        created_at $dt
    )";
    @$conn->query($sqlActLogs);

    // 4. Sales Invoice Returns tables
    $sqlInvRet = "CREATE TABLE IF NOT EXISTS invoice_returns (
        id $pk,
        return_number VARCHAR(64),
        invoice_id INT,
        customer_id INT,
        processed_by INT,
        processed_by_name VARCHAR(150),
        notes TEXT,
        created_at $dt
    )";
    @$conn->query($sqlInvRet);

    $sqlInvRetItems = "CREATE TABLE IF NOT EXISTS invoice_return_items (
        id $pk,
        return_id INT,
        invoice_id INT,
        product_id INT,
        product_name VARCHAR(255),
        sold_qty DOUBLE DEFAULT 0,
        return_qty DOUBLE DEFAULT 0,
        location_code VARCHAR(100),
        created_at $dt
    )";
    @$conn->query($sqlInvRetItems);

    if ($isSqlite) {
        fixSqliteNullIdTable($conn, 'followup_history', $sqlFuHist);
        fixSqliteNullIdTable($conn, 'activity_logs', $sqlActLogs);
        fixSqliteNullIdTable($conn, 'invoice_returns', $sqlInvRet);
        fixSqliteNullIdTable($conn, 'invoice_return_items', $sqlInvRetItems);
    }
}

function logActivity($conn, $module, $activity, $prevVal = '', $newVal = '') {
    ensureErpEnhancementTables($conn);
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $uid   = (int)($_SESSION['user']['id'] ?? 0);
    $uname = $conn->real_escape_string((string)($_SESSION['user']['name'] ?? $_SESSION['user']['email'] ?? 'System'));
    $mod   = $conn->real_escape_string((string)$module);
    $act   = $conn->real_escape_string((string)$activity);
    $prev  = $conn->real_escape_string((string)$prevVal);
    $upd   = $conn->real_escape_string((string)$newVal);

    @$conn->query("INSERT INTO activity_logs (user_id, user_name, module, activity, previous_value, updated_value)
                   VALUES ($uid, '$uname', '$mod', '$act', '$prev', '$upd')");
}
