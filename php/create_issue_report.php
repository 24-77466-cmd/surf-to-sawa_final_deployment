<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/issue_helpers.php';

function issue_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    issue_json_response(['success' => false, 'message' => 'Please log in with a user account to report an issue.'], 401);
}

$data = json_decode(file_get_contents('php://input'), true);
$data = is_array($data) ? $data : [];
$issueType = $data['issue_type'] ?? null;
$description = trim($data['description'] ?? '');

if (!is_valid_issue_type($issueType)) {
    issue_json_response(['success' => false, 'message' => 'Please select a valid issue type.'], 400);
}

if (strlen($description) < 5) {
    issue_json_response(['success' => false, 'message' => 'Please provide a detailed description (at least 5 characters).'], 400);
}

$userId = (int) $_SESSION['user_id'];
try {
    ensure_issue_reports_table($conn);
    $pendingCheck = $conn->prepare("SELECT COUNT(*) AS total FROM issue_reports WHERE user_id = ? AND status IN ('pending', 'in_progress')");
    $pendingCheck->bind_param('i', $userId);
    $pendingCheck->execute();
    $pendingCount = (int) ($pendingCheck->get_result()->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) {
    error_log('Issue report pre-check failed: ' . $e->getMessage());
    issue_json_response(['success' => false, 'message' => 'Issue reporting is not available right now. Please contact support.'], 500);
}

if ($pendingCount >= 5) {
    issue_json_response(['success' => false, 'message' => 'You already have 5 active reported issues. Please wait for them to be addressed before opening a new one.'], 429);
}

$reference = generate_issue_reference();
try {
    $stmt = $conn->prepare("INSERT INTO issue_reports (reference, user_id, issue_type, description, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param('siss', $reference, $userId, $issueType, $description);
    $stmt->execute();
    $reportId = (int) $conn->insert_id;
} catch (Throwable $e) {
    error_log('Issue report creation failed: ' . $e->getMessage());
    issue_json_response(['success' => false, 'message' => 'Could not create the issue report. Please try again.'], 500);
}

issue_json_response([
    'success' => true,
    'message' => 'Your issue report has been submitted. Our team will review it shortly.',
    'report' => [
        'id' => $reportId,
        'reference' => $reference,
        'issue_type' => $issueType,
        'description' => $description,
        'status' => 'pending'
    ]
]);
?>
