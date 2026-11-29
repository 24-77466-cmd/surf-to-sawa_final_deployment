<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/log_helper.php';

function admin_issue_review_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    admin_issue_review_response(['success' => false, 'message' => 'Unauthorized'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$data = is_array($data) ? $data : [];
$reportId = filter_var($data['report_id'] ?? null, FILTER_VALIDATE_INT);
$status = $data['status'] ?? '';
$allowedStatuses = ['pending', 'in_progress', 'resolved', 'closed'];

if (!$reportId || !in_array($status, $allowedStatuses, true)) {
    admin_issue_review_response(['success' => false, 'message' => 'Choose a valid report and status.'], 400);
}

try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('SELECT user_id, reference, issue_type, status FROM issue_reports WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $reportId);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    if (!$report) {
        $conn->rollback();
        admin_issue_review_response(['success' => false, 'message' => 'Issue report not found.'], 404);
    }

    $adminId = (int) $_SESSION['user_id'];
    $update = $conn->prepare("UPDATE issue_reports SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
    $update->bind_param('sii', $status, $adminId, $reportId);
    $update->execute();

    $action = 'ISSUE_REPORT_UPDATED';
    $detail = 'Updated status of ' . $report['reference'] . ' (' . $report['issue_type'] . ') to ' . strtoupper($status);
    log_action($conn, $action, (string) $report['reference'], $detail);
    $conn->commit();

    admin_issue_review_response([
        'success' => true,
        'status' => $status,
        'message' => 'Issue report status updated to ' . str_replace('_', ' ', $status) . '.'
    ]);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('Issue report review failed: ' . $e->getMessage());
    admin_issue_review_response(['success' => false, 'message' => 'Could not update issue report status.'], 500);
}
?>
