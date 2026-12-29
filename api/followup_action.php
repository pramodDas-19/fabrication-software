<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
include_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

ensureErpEnhancementTables($conn);

$action = trim($_REQUEST['action'] ?? '');

if ($action === 'get_history') {
    $fid = (int)($_GET['followup_id'] ?? 0);
    $rows = [];
    $res = $conn->query("SELECT * FROM followup_history WHERE followup_id = $fid ORDER BY id DESC");
    if ($res) {
        while ($r = $res->fetch_assoc()) $rows[] = $r;
    }
    echo json_encode(['status' => 'success', 'data' => $rows]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

if ($action === 'update_followup') {
    $fid      = (int)($_POST['followup_id'] ?? 0);
    $newStat  = trim($conn->real_escape_string($_POST['status'] ?? 'Pending'));
    $newDate  = trim($conn->real_escape_string($_POST['followup_date'] ?? ''));
    $assigned = (int)($_POST['assigned_to'] ?? 0);
    $remarks  = trim($conn->real_escape_string($_POST['remarks'] ?? ''));

    $curRes = $conn->query("SELECT * FROM quotation_followups WHERE id = $fid LIMIT 1");
    if (!$curRes || $curRes->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Follow-up record not found']);
        exit;
    }
    $cur = $curRes->fetch_assoc();
    $prevStat = $conn->real_escape_string($cur['status'] ?? 'Pending');
    $prevDate = $conn->real_escape_string($cur['followup_date'] ?? '');
    $qid      = (int)$cur['quotation_id'];

    $dateSql = $newDate !== '' ? "followup_date = '$newDate'," : "";
    $updSql = "UPDATE quotation_followups SET
                $dateSql
                status = '$newStat',
                assigned_to = $assigned,
                notes = '$remarks',
                updated_at = CURRENT_TIMESTAMP
               WHERE id = $fid";

    if ($conn->query($updSql)) {
        $uid = (int)($_SESSION['user']['id'] ?? 0);
        $uname = $conn->real_escape_string((string)($_SESSION['user']['name'] ?? $_SESSION['user']['email'] ?? 'Staff'));
        $conn->query("INSERT INTO followup_history (followup_id, quotation_id, user_id, user_name, previous_status, new_status, previous_date, new_date, remarks)
                      VALUES ($fid, $qid, $uid, '$uname', '$prevStat', '$newStat', '$prevDate', '$newDate', '$remarks')");

        logActivity($conn, 'Follow-Ups', "Updated Follow-Up #$fid (QTN #$qid)", "$prevStat | $prevDate", "$newStat | $newDate");
        echo json_encode(['status' => 'success', 'message' => 'Follow-up updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

if ($action === 'create_followup') {
    $qid     = (int)($_POST['quotation_id'] ?? 0);
    $fdate   = trim($conn->real_escape_string($_POST['followup_date'] ?? date('Y-m-d', strtotime('+1 day'))));
    $status  = trim($conn->real_escape_string($_POST['status'] ?? 'Pending'));
    $method  = trim($conn->real_escape_string($_POST['method'] ?? 'message'));
    $remarks = trim($conn->real_escape_string($_POST['remarks'] ?? ''));
    $uid     = (int)($_SESSION['user']['id'] ?? 0);

    if ($qid <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a quotation.']);
        exit;
    }

    $sql = "INSERT INTO quotation_followups (quotation_id, followup_date, method, notes, status, assigned_to)
            VALUES ($qid, '$fdate', '$method', '$remarks', '$status', $uid)";
    if ($conn->query($sql)) {
        $newId = $conn->insert_id();
        $uname = $conn->real_escape_string((string)($_SESSION['user']['name'] ?? $_SESSION['user']['email'] ?? 'Staff'));
        $conn->query("INSERT INTO followup_history (followup_id, quotation_id, user_id, user_name, previous_status, new_status, previous_date, new_date, remarks)
                      VALUES ($newId, $qid, $uid, '$uname', '', '$status', '', '$fdate', '$remarks')");
        logActivity($conn, 'Follow-Ups', "Created Follow-Up #$newId for QTN #$qid", '', "$status | $fdate");
        echo json_encode(['status' => 'success', 'message' => 'Follow-up created.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
