<?php
declare(strict_types=1);

$dumpPath = $argv[1] ?? __DIR__ . '/hostinger_latest_dump_20261014.sql';
$databasePath = dirname(__DIR__) . '/fabrication_admin.db';
$stagingPath = $databasePath . '.staging';

if (!is_file($dumpPath)) {
    fwrite(STDERR, "SQL dump not found: {$dumpPath}\n");
    exit(1);
}

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "PHP's PDO SQLite driver is not available.\n");
    exit(1);
}

$dump = file_get_contents($dumpPath);
if ($dump === false) {
    fwrite(STDERR, "Unable to read SQL dump: {$dumpPath}\n");
    exit(1);
}

preg_match_all(
    '/CREATE TABLE IF NOT EXISTS `([^`]+)`\s*\((.*?)\)\s*ENGINE=[^;]+;/si',
    $dump,
    $createMatches,
    PREG_SET_ORDER
);

if (count($createMatches) !== 18) {
    fwrite(STDERR, 'Expected 18 table definitions; found ' . count($createMatches) . ".\n");
    exit(1);
}

$createStatements = [];
foreach ($createMatches as $match) {
    $tableName = $match[1];
    $statement = preg_replace(
        '/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i',
        'INTEGER PRIMARY KEY AUTOINCREMENT',
        $match[0]
    );
    $statement = preg_replace(
        '/^\s*UNIQUE KEY\s+`[^`]+`\s*(\([^)]+\))\s*$/mi',
        '  UNIQUE $1',
        $statement
    );
    $statement = preg_replace('/\s+ENGINE=[^;]+;$/i', ';', $statement);

    if ($tableName === 'users') {
        $statement = preg_replace(
            '/(`id` INTEGER PRIMARY KEY AUTOINCREMENT,)/',
            "$1\n  `name` TEXT DEFAULT NULL,",
            $statement,
            1
        );
    }

    $createStatements[$tableName] = $statement;
}

preg_match_all(
    '/-- Dumping data for table `([^`]+)` \((\d+) rows\)/',
    $dump,
    $rowCountMatches,
    PREG_SET_ORDER
);
$expectedRows = [];
foreach ($rowCountMatches as $match) {
    $expectedRows[$match[1]] = (int)$match[2];
}

$insertStatements = [];
$offset = 0;
while (($start = strpos($dump, 'INSERT INTO `', $offset)) !== false) {
    $quoted = false;
    $end = null;
    $length = strlen($dump);

    for ($index = $start; $index < $length; $index++) {
        $character = $dump[$index];

        if ($quoted) {
            if ($character === '\\') {
                $index++;
                continue;
            }
            if ($character === "'" && ($dump[$index + 1] ?? '') === "'") {
                $index++;
                continue;
            }
            if ($character === "'") {
                $quoted = false;
            }
            continue;
        }

        if ($character === "'") {
            $quoted = true;
        } elseif ($character === ';') {
            $end = $index;
            break;
        }
    }

    if ($end === null) {
        fwrite(STDERR, "An INSERT statement is missing its terminating semicolon.\n");
        exit(1);
    }

    $insertStatements[] = substr($dump, $start, $end - $start + 1);
    $offset = $end + 1;
}

if (count($insertStatements) !== count($expectedRows)) {
    fwrite(STDERR, 'Expected ' . count($expectedRows) . ' data inserts; found ' . count($insertStatements) . ".\n");
    exit(1);
}

foreach ([$stagingPath, $stagingPath . '-journal', $stagingPath . '-wal', $stagingPath . '-shm'] as $path) {
    if (is_file($path) && !unlink($path)) {
        fwrite(STDERR, "Unable to remove stale staging file: {$path}\n");
        exit(1);
    }
}

try {
    $pdo = new PDO('sqlite:' . $stagingPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->beginTransaction();

    foreach ($createStatements as $statement) {
        $pdo->exec($statement);
    }
    foreach ($insertStatements as $statement) {
        $pdo->exec($statement);
    }

    foreach ($expectedRows as $tableName => $expectedCount) {
        $actualCount = (int)$pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
        if ($actualCount !== $expectedCount) {
            throw new RuntimeException(
                "Row count mismatch for {$tableName}: expected {$expectedCount}, found {$actualCount}."
            );
        }
    }

    $pdo->commit();
    $pdo = null;
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    unset($pdo);
    @unlink($stagingPath);
    fwrite(STDERR, "Staging import failed: {$error->getMessage()}\n");
    exit(1);
}

$backupPath = $databasePath . '.backup_' . date('Ymd_His');
if (is_file($databasePath) && !rename($databasePath, $backupPath)) {
    @unlink($stagingPath);
    fwrite(STDERR, "Unable to move the current database to its backup path.\n");
    exit(1);
}

if (!rename($stagingPath, $databasePath)) {
    if (is_file($backupPath)) {
        @rename($backupPath, $databasePath);
    }
    fwrite(STDERR, "Unable to install the staged database; the previous database was restored if possible.\n");
    exit(1);
}

echo 'Imported ' . count($createStatements) . " tables and validated row counts for " . count($expectedRows) . " tables.\n";
if (is_file($backupPath)) {
    echo "Previous database backup: {$backupPath}\n";
}