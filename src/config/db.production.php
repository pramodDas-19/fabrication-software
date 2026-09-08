<?php
// PRODUCTION (Hostinger) database config — connects to real MySQL.
//
// This file is NOT used automatically. When deploying to Hostinger:
//   1. Fill in your real MySQL credentials below (from hPanel > Databases > MySQL Databases).
//   2. Upload this file to the server as `src/config/db.php` (replacing, on the SERVER ONLY,
//      the SQLite version that your local machine uses).
// Your local `src/config/db.php` (SQLite) stays completely untouched — the two files are
// kept separate on purpose so nothing about local dev ever changes.

$mysql_host = 'localhost';
$mysql_user = 'YOUR_DB_USERNAME';
$mysql_pass = 'YOUR_DB_PASSWORD';
$mysql_db   = 'YOUR_DB_NAME';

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
