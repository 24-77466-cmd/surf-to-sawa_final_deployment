<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/issue_helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in first.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
try {
    ensure_issue_reports_table($conn);
    $stmt = $conn->prepare('SELECT id, reference, issue_type, description, status, created_at, reviewed_at FROM issue_reports WHERE user_id = ? ORDER BY id DESC LIMIT 25');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $reports[] = $row;
    }
} catch (Throwable $e) {
    error_log('Issue report history failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load your reports. Please contact support.']);
    exit;
}

echo json_encode(['success' => true, 'reports' => $reports]);
?>
