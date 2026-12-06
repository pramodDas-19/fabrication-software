<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn->query("
    CREATE TABLE IF NOT EXISTS notification_states (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        notif_key TEXT NOT NULL,
        is_read INTEGER DEFAULT 0,
        is_dismissed INTEGER DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, notif_key)
    )
");

$userId = (int)$_SESSION['user']['id'];
$action = trim((string)($_POST['action'] ?? ''));

function upsertNotifState($conn, int $userId, string $key, int $isRead, int $isDismissed): void {
    $key = trim($key);
    if ($key === '') return;
    $esc = $conn->real_escape_string($key);
    $chk = $conn->query("SELECT id, is_read, is_dismissed FROM notification_states WHERE user_id = $userId AND notif_key = '$esc' LIMIT 1");
    if ($chk && $chk->num_rows > 0) {
        $row = $chk->fetch_assoc();
        $r = max((int)$row['is_read'], $isRead);
        $d = max((int)$row['is_dismissed'], $isDismissed);
        $conn->query("UPDATE notification_states SET is_read = $r, is_dismissed = $d, updated_at = CURRENT_TIMESTAMP WHERE id = " . (int)$row['id']);
    } else {
        $conn->query("INSERT INTO notification_states (user_id, notif_key, is_read, is_dismissed) VALUES ($userId, '$esc', $isRead, $isDismissed)");
    }
}

if ($action === 'mark_read') {
    $key = (string)($_POST['notif_key'] ?? '');
    upsertNotifState($conn, $userId, $key, 1, 0);
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'dismiss') {
    $key = (string)($_POST['notif_key'] ?? '');
    upsertNotifState($conn, $userId, $key, 1, 1);
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'mark_all_read' || $action === 'clear_all') {
    $keys = json_decode($_POST['keys_json'] ?? '[]', true);
    if (is_array($keys)) {
        $d = ($action === 'clear_all') ? 1 : 0;
        foreach ($keys as $k) {
            upsertNotifState($conn, $userId, (string)$k, 1, $d);
        }
    }
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
