<?php
// PRODUCTION (Hostinger) database config — connects to real MySQL.
//
// This file is NOT used automatically. When deploying to Hostinger:
//   1. Fill in your real MySQL credentials below (from hPanel > Databases > MySQL Databases).
//   2. Upload this file to the server as `src/config/db.php` (replacing, on the SERVER ONLY,
//      the SQLite version that your local machine uses).
// Your local `src/config/db.php` (SQLite) stays completely untouched — the two files are
// kept separate on purpose so nothing about local dev ever changes.

date_default_timezone_set('Asia/Kolkata');
mysqli_report(MYSQLI_REPORT_OFF);

$mysql_host = 'localhost';
$mysql_user = 'u444585826_omsai';
$mysql_pass = 'Z?A+$Y|7j';
$mysql_db   = 'u444585826_omsai';

// The app calls ->insert_id(), ->error(), ->errno() as METHODS everywhere (that's how the
// local SQLite shim exposes them). Real mysqli exposes these as PROPERTIES instead, so a
// bare mysqli connection would fatal on every save. This subclass adds method wrappers
// around the real properties so the exact same app code works unmodified against MySQL.
class MysqliMethodCompat extends mysqli {
    public function insert_id(): int|string {
        return $this->insert_id;
    }
    public function error(): string {
        return $this->error;
    }
    public function errno(): int {
        return $this->errno;
    }
}

$conn = new MysqliMethodCompat($mysql_host, $mysql_user, $mysql_pass, $mysql_db);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$userCodeColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'user_code'");
if ($userCodeColumn && $userCodeColumn->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN user_code VARCHAR(32) NULL");
}

$userRows = $conn->query("SELECT id, name, user_code FROM users ORDER BY id ASC");
$usedCodes = [];
$updateUserCode = $conn->prepare("UPDATE users SET user_code = ? WHERE id = ?");
while ($user = $userRows->fetch_assoc()) {
    $userCode = trim((string)($user['user_code'] ?? ''));
    if ($userCode === '' || isset($usedCodes[strtolower($userCode)])) {
        $nameCode = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)($user['name'] ?? '')));
        $baseCode = substr($nameCode, 0, 3) ?: 'usr';
        $userCode = $baseCode;
        $suffix = 2;
        while (isset($usedCodes[strtolower($userCode)])) {
            $userCode = $baseCode . $suffix;
            $suffix++;
        }
        $updateUserCode->bind_param("si", $userCode, $user['id']);
        $updateUserCode->execute();
    }
    $usedCodes[strtolower($userCode)] = true;
}

$userCodeIndex = $conn->query("SHOW INDEX FROM users WHERE Key_name = 'idx_users_user_code'");
if ($userCodeIndex && $userCodeIndex->num_rows === 0) {
    $conn->query("CREATE UNIQUE INDEX idx_users_user_code ON users(user_code)");
}
