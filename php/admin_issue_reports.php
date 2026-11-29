<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$sql = "SELECT r.id, r.reference, r.user_id, u.fullname, u.email, u.phone_e164,
               r.issue_type, r.description, r.status, r.created_at, r.reviewed_at,
               reviewer.fullname AS reviewer_name
        FROM issue_reports r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by
        ORDER BY (r.status = 'pending') DESC, (r.status = 'in_progress') DESC, r.id DESC
        LIMIT 200";
try {
    require_once __DIR__ . '/issue_helpers.php';
    ensure_issue_reports_table($conn);
    $result = $conn->query($sql);
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $row['user_id'] = (int) $row['user_id'];
        $reports[] = $row;
    }
} catch (Throwable $e) {
    error_log('Admin issue reports failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load issue reports.']);
    exit;
}

echo json_encode(['success' => true, 'reports' => $reports]);
?>
