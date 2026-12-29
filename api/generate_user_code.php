<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';

requireRoles(['admin'], true);

$name = trim((string)($_GET['name'] ?? $_POST['name'] ?? ''));
$offset = max(0, (int)($_GET['offset'] ?? $_POST['offset'] ?? 0));

$clean = strtoupper(preg_replace('/[^a-z]/i', '', $name));
$prefix = substr($clean, 0, 3);
if (strlen($prefix) < 3) {
    $prefix = str_pad($prefix, 3, 'U');
}

$seq = 1 + $offset;
$stmt = $conn->prepare("SELECT id FROM users WHERE LOWER(user_code) = LOWER(?) LIMIT 1");
while ($seq < 9999) {
    $candidate = $prefix . sprintf('%03d', $seq);
    $stmt->bind_param("s", $candidate);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        echo json_encode(['success' => true, 'user_code' => $candidate, 'seq' => $seq]);
        exit;
    }
    $seq++;
}

echo json_encode(['success' => false, 'message' => 'Unable to generate unique user code.']);
