<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized access.');
}

$userId = (int)($_GET['id'] ?? 0);
$currentUserId = (int)($_SESSION['user']['id'] ?? 0);

if ($userId <= 0) {
    header('Location: userlists.php?error=invalid');
    exit;
}

if ($userId === $currentUserId) {
    header('Location: userlists.php?error=self');
    exit;
}

$userCheck = $conn->prepare('SELECT id FROM users WHERE id = ?');
$userCheck->bind_param('i', $userId);
if (!$userCheck->execute()) {
    header('Location: userlists.php?error=delete');
    exit;
}

$userResult = $userCheck->get_result();
if (!$userResult || $userResult->num_rows === 0) {
    header('Location: userlists.php?error=not-found');
    exit;
}

try {
    if (!$conn->begin_transaction()) {
        throw new RuntimeException('Unable to begin transaction.');
    }

    if (!$conn->query("UPDATE quotations SET created_by = NULL WHERE created_by = $userId")) {
        throw new RuntimeException($conn->error());
    }

    if (!$conn->query("DELETE FROM users WHERE id = $userId")) {
        throw new RuntimeException($conn->error());
    }

    if (!$conn->commit()) {
        throw new RuntimeException('Unable to commit transaction.');
    }

    header('Location: userlists.php?deleted=1');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    header('Location: userlists.php?error=delete');
    exit;
}